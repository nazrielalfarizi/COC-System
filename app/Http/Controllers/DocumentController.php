<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CocDocument;
use App\Services\BookingNumberService;
use App\Services\DocumentAccess;
use App\Services\SerialNumberService;
use App\Services\WorkflowService;
use App\Support\Status;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DocumentController extends Controller
{
    public function __construct(private DocumentAccess $access, private WorkflowService $workflow) {}

    /** Isian Input Form; Booking Number & Serial Number dibuat otomatis oleh sistem */
    private function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'revision' => 'required|string|max:20',
            'reason' => 'required|string|max:2000',
            'product_type' => 'required|string|max:100',
        ];
    }

    /** FR-08: daftar dokumen (Admin semua; user lain hanya yang terkait) */
    public function index(Request $request)
    {
        $user = $request->user();
        $base = CocDocument::visibleTo($user);
        $stats = [
            'total' => (clone $base)->count(),
            'unassigned' => (clone $base)->where('process_status', Status::BELUM_DITUGASKAN)->count(),
            'assigned' => (clone $base)->where('process_status', '!=', Status::BELUM_DITUGASKAN)->count(),
        ];
        $docs = CocDocument::with(['template', 'parent', 'minorForm'])->visibleTo($user)
            ->search($request->q)
            ->when($request->form, fn ($q, $f) => $q->where('form_type', $f))
            ->when($request->status, fn ($q, $s) => $q->where('process_status', $s))
            ->when($request->final, fn ($q, $f) => $q->where('final_status', $f))
            ->orderBy('id', $request->sort === 'oldest' ? 'asc' : 'desc')
            ->paginate(15)->withQueryString();

        return view('documents.index', compact('docs', 'stats'));
    }

    public function create(Request $request, BookingNumberService $booking, SerialNumberService $serial)
    {
        abort_unless($request->user()->canAuthor(), 403, 'Hanya Staff, Admin, atau CVE yang dapat membuat dokumen.');

        return view('documents.create', ['nextNumber' => $booking->peek(), 'nextSerial' => $serial->peek()]);
    }

    /** Dokumen pertama selalu Form Major EST/Form 248 (Template A) */
    public function store(Request $request)
    {
        abort_unless($request->user()->canAuthor(), 403);
        $doc = $this->workflow->createMajorForm($request->validate($this->rules()), $request->user());
        $msg = "{$doc->formLabel()} {$doc->booking_number} berhasil dibuat.";

        // Admin & Staff langsung diarahkan ke penugasan ("Simpan Lanjut Penugasan")
        return $request->user()->canAssignPersonnel()
            ? redirect()->route('assignments.edit', $doc)->with('ok', $msg.' Silakan tetapkan personel.')
            : redirect()->route('documents.show', $doc)->with('ok', $msg.' Staff/Admin akan menetapkan personel.');
    }

    public function show(Request $request, CocDocument $document)
    {
        $user = $request->user();
        $document->load(['template', 'creator', 'parent', 'minorForm.parent', 'minorForm.approvals.user', 'panelAssignments.panel', 'panelAssignments.user', 'personnel.user', 'approvals.user', 'archive']);
        abort_unless($this->access->canView($user, $document), 403, 'Anda tidak ditugaskan pada dokumen ini.');
        $logs = ActivityLog::with('user')->where('subject_type', CocDocument::class)->where('subject_id', $document->id)->latest('id')->get();
        $canManage = $this->access->canManage($user, $document);
        $approvalBlocker = $this->workflow->approvalRequestBlocker($document);

        return view('documents.show', [
            'doc' => $document, 'logs' => $logs,
            'canManage' => $canManage,
            'canAssign' => $this->access->canAssign($user, $document),
            'canFill' => $this->access->canFill($user, $document),
            'pendingApproval' => $this->access->pendingApproval($user, $document),
            'canRequestApproval' => $canManage && $approvalBlocker === null,
            'approvalHint' => $canManage && $document->process_status === Status::PENGISIAN_SELESAI ? $approvalBlocker : null,
            'canClose' => $this->access->canClose($user, $document),
            'canOpen' => $this->access->chainLinks($user, $document),
            'approvalDoc' => $document->approvalDocument(),
            'progress' => $document->progress(),
        ]);
    }

    public function edit(Request $request, CocDocument $document)
    {
        abort_unless($this->access->canManage($request->user(), $document) && $document->isEditable(), 403);

        return view('documents.create', ['doc' => $document]);
    }

    /**
     * Booking Number, tanggal pembuatan & Serial Number tidak dapat diubah lewat edit (FR-06, BR-05).
     * Target Approval tidak ada di form pembuatan, sehingga dilengkapi di sini.
     * D. Reference Form 241 diisi sistem dengan Booking Number Form 248 sehingga tidak diubah di sini.
     */
    public function update(Request $request, CocDocument $document)
    {
        abort_unless($this->access->canManage($request->user(), $document) && $document->isEditable(), 403);
        $data = $request->validate($this->rules() + [
            'approval_target' => 'nullable|string|max:255',
        ]);
        $document->update($data);
        ActivityLog::record('document.updated', "Mengubah identitas {$document->booking_number}", $document);

        return redirect()->route('documents.show', $document)->with('ok', 'Identitas dokumen diperbarui.');
    }

    /** FR-12: editor form (Content Editor / Panel Specific Content Editor) */
    public function fill(Request $request, CocDocument $document)
    {
        $user = $request->user();
        $document->load(['template', 'panelAssignments.panel', 'personnel', 'parent', 'minorForm']);
        abort_unless($this->access->canView($user, $document), 403, 'Anda tidak ditugaskan pada dokumen ini.');
        $canManage = $this->access->canManage($user, $document);
        abort_unless($canManage || $this->access->assignedPanelIds($user, $document), 403, 'Tidak ada panel yang ditugaskan kepada Anda pada dokumen ini.');
        $editable = $this->access->fillableQuestionIds($user, $document);

        // Baris yang ditampilkan: pertanyaan yang boleh diisi + judul butir yang menaunginya.
        // Admin/Staff melihat semua baris.
        $rows = $document->questionsForForm();
        if (! $canManage) {
            $keep = collect();
            $pendingHeads = [];
            foreach ($rows as $q) {
                if ($q->is_heading) {
                    $pendingHeads = array_filter($pendingHeads, fn ($h) => $h->criterion_id === $q->criterion_id && $h->level < $q->level);
                    $pendingHeads[] = $q;

                    continue;
                }
                $pendingHeads = array_filter($pendingHeads, fn ($h) => $h->criterion_id === $q->criterion_id && $h->level < $q->level);
                if (in_array($q->id, $editable, true)) {
                    foreach ($pendingHeads as $h) {
                        $keep->put($h->id, $h);
                    }
                    $pendingHeads = [];
                    $keep->put($q->id, $q);
                }
            }
            $rows = $rows->filter(fn ($q) => $keep->has($q->id))->values();
        }
        $questions = $rows->groupBy(fn ($q) => $q->criterion->section_id)->map(fn ($g) => $g->groupBy('criterion_id'));
        $answers = $document->answers()->with('filler')->get()->keyBy('question_id');

        return view('documents.fill', [
            'doc' => $document, 'questions' => $questions, 'answers' => $answers, 'editable' => $editable,
            'canManage' => $canManage, 'myPanels' => $document->panelNamesFor($user),
            'canOpen' => $this->access->chainLinks($user, $document),
            'readonly' => ! $document->isEditable(),
            'canSubmit' => $document->isEditable() && $this->access->canFill($user, $document),
            'progress' => $document->progress(),
            'missing' => $request->session()->get('missing', []),
        ]);
    }

    public function saveAnswers(Request $request, CocDocument $document)
    {
        $user = $request->user();
        $document->load(['template', 'panelAssignments', 'personnel']);
        abort_unless($this->access->canFill($user, $document), 403, 'Anda tidak dapat mengisi dokumen ini.');
        $request->validate([
            'answers' => 'array', 'answers.*.decision' => 'nullable|in:yes,no,na', 'answers.*.justification' => 'nullable|string|max:5000',
            'change_kind' => 'nullable|in:repair,alteration', 'change_kind_justification' => 'nullable|string|max:5000',
        ]);

        // Form Minor bagian E (Repair/Alteration) ditentukan Admin/Staff; menentukan bagian F atau G yang diisi
        $changed = false;
        if ($document->form_type === 'minor' && $this->access->canManage($user, $document) && $request->has('change_kind')) {
            $document->fill([
                'change_kind' => $request->input('change_kind') ?: null,
                'change_kind_justification' => trim((string) $request->input('change_kind_justification')) ?: null,
            ]);
            if ($document->isDirty()) {
                $document->save();
                $changed = true;
                ActivityLog::record('document.change_kind', "Menetapkan bagian E {$document->booking_number}: ".(CocDocument::CHANGE_KINDS[$document->change_kind] ?? '-'), $document);
            }
        }

        $allowed = $this->access->fillableQuestionIds($user, $document);
        $n = $this->workflow->saveAnswers($document, $user, $request->input('answers', []), $allowed);

        if ($request->input('then') === 'submit') {
            return $this->submit($request, $document->fresh());
        }

        return back()->with('ok', ($n || $changed) ? 'Draft tersimpan'.($n ? " ({$n} jawaban diperbarui)." : '.') : 'Tidak ada perubahan.');
    }

    /** FR-13/14 */
    public function submit(Request $request, CocDocument $document)
    {
        $document->load(['template', 'panelAssignments', 'personnel']);
        abort_unless($this->access->canFill($request->user(), $document), 403);
        try {
            $minor = $this->workflow->submit($document, $request->user());
        } catch (ValidationException $e) {
            // Hambatan di luar kelengkapan jawaban tampil sebagai satu pesan: perubahan klasifikasi Form 248
            // yang sudah melahirkan Form 241 (hanya Admin) atau penugasan panel tanpa CVE/AWO untuk sign-off
            if ($blocker = $e->errors()['classification'][0] ?? $e->errors()['signoff'][0] ?? null) {
                return redirect()->route('documents.fill', $document)->with('err', $blocker);
            }
            $msgs = collect($e->errors())->flatten()->all();

            return redirect()->route('documents.fill', $document)->with('missing', $msgs)
                ->with('err', 'Form belum dapat dikirim. Lengkapi jawaban berikut.');
        }
        $document->refresh();
        $msg = 'Form dikirim. Status akhir: '.strtoupper($document->final_status).'.';
        if ($minor) {
            $msg .= " Semua jawaban No/N/A, sistem membuat Form 241 {$minor->booking_number} (Serial Number sama, D. Reference {$document->booking_number}).";
        } elseif ($document->final_status === 'major') {
            $msg .= ' Lanjutkan dengan Ajukan Persetujuan.';
        }

        return redirect()->route('documents.show', $document)->with('ok', $msg);
    }

    public function requestApproval(Request $request, CocDocument $document)
    {
        $document->load(['panelAssignments', 'personnel']);
        abort_unless($this->access->canManage($request->user(), $document), 403);
        $this->workflow->requestApproval($document);

        return back()->with('ok', 'Permintaan persetujuan dikirim. Personel Verified By (CVE) memverifikasi lebih dulu, lalu Approved By (AWO) menyetujui.');
    }

    /** Mgr menutup rangkaian CoC yang sudah disetujui (close loop) */
    public function close(Request $request, CocDocument $document)
    {
        abort_unless($request->user()->isManager(), 403, 'Hanya SE2K Mgr yang dapat menutup CoC.');
        $this->workflow->close($document);

        return back()->with('ok', "CoC {$document->booking_number} ditutup.");
    }

    /** FR-18: PDF dari data sistem; dokumen yang belum disetujui diberi tanda DRAFT */
    public function pdf(Request $request, CocDocument $document)
    {
        $document->load(['panelAssignments', 'personnel']);
        abort_unless($this->access->canView($request->user(), $document), 403);
        $name = str_replace('/', '-', $document->booking_number).'.pdf';

        return $this->workflow->renderPdf($document)->stream($name);
    }
}
