<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CocDocument;
use App\Models\CocNotification;
use App\Models\Panel;
use App\Models\PanelAssignment;
use App\Models\PersonnelAssignment;
use App\Models\User;
use App\Services\DocumentAccess;
use App\Services\WorkflowService;
use App\Support\Status;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * FR-09 Penugasan (per Panel 0-8, sesuai "Questioner Panel n") & FR-10 Penugasan Personel.
 * Seluruh penugasan satu dokumen disimpan sekaligus lewat tombol "Simpan Penugasan".
 * Spv/Mgr mengatur semua dokumen; Staff hanya dokumen yang ia buat atau ia terlibat di dalamnya.
 */
class AssignmentController extends Controller
{
    public function __construct(private WorkflowService $workflow, private DocumentAccess $access) {}

    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user->canAssignPersonnel(), 403, 'Penugasan hanya untuk Staff atau Admin.');
        $docs = CocDocument::with(['panelAssignments', 'personnel', 'template'])->visibleTo($user)->search($request->q)
            ->whereIn('process_status', Status::EDITABLE)->latest('id')->paginate(20)->withQueryString();

        return view('assignments.index', compact('docs'));
    }

    public function edit(Request $request, CocDocument $document)
    {
        $document->load(['panelAssignments.user', 'personnel.user', 'template', 'creator', 'parent']);
        abort_unless($this->access->canAssign($request->user(), $document), 403, 'Anda tidak dapat mengatur penugasan dokumen ini.');
        $questions = $document->answerableQuestions();
        // Panel yang muncul di form + cakupannya (bagian/kriteria & jumlah pertanyaan)
        $panels = $document->formPanels()->map(function ($p) use ($questions) {
            $qs = $questions->where('panel_id', $p->id);
            $p->setAttribute('question_count', $qs->count());
            $p->setAttribute('coverage', $qs->groupBy('criterion_id')->map(fn ($g) => $g->first()->criterion->section->code.'. '
                .ucwords(strtolower($g->first()->criterion->name)).' ('.$g->pluck('number')->implode(', ').')')->values());
            $p->setAttribute('eligible', $p->eligibleUsers());

            return $p;
        });

        return view('assignments.edit', ['doc' => $document, 'panels' => $panels, 'signoff' => $this->signoffFromPanels($document, $panels)]);
    }

    /**
     * Verified By (CVE) & Approved By (AWO) dari penugasan panel yang tersimpan, untuk tampilan awal;
     * assignments.js memperbaruinya setiap kali pilihan panel berubah.
     *
     * @param  Collection<int, Panel>  $panels  panel yang muncul di form dokumen
     * @return array<string, Collection<int, array{name: string, panels: array<int, int>}>>
     */
    private function signoffFromPanels(CocDocument $document, Collection $panels): array
    {
        $numbers = $panels->pluck('number', 'id');
        $assignments = $document->panelAssignments->filter(fn ($a) => $numbers->has($a->panel_id))
            ->sortBy([['panel_id', 'asc'], ['id', 'asc']]);

        return collect(PersonnelAssignment::KIND_BY_AFFILIATION)->mapWithKeys(fn ($kind, $affiliation) => [
            $kind => $assignments->where('affiliation', $affiliation)->groupBy('user_id')->map(fn ($rows) => [
                'name' => $rows->first()->user->name,
                'panels' => $rows->map(fn ($a) => $numbers[$a->panel_id])->unique()->values()->all(),
            ])->values(),
        ])->all();
    }

    public function update(Request $request, CocDocument $document)
    {
        $document->load(['panelAssignments', 'personnel']);
        abort_unless($this->access->canAssign($request->user(), $document), 403, 'Anda tidak dapat mengatur penugasan dokumen ini.');
        if (! $document->isEditable()) {
            throw ValidationException::withMessages(['panels' => 'Penugasan tidak bisa diubah setelah form dikirim.']);
        }
        $request->validate([
            'panels' => 'array', 'panels.*' => 'array', 'panels.*.*' => 'nullable|integer|exists:users,id',
        ]);

        $document->load(['template', 'panelAssignments.panel', 'panelAssignments.user']);
        $panels = $document->formPanels()->keyBy('id');
        $max = config('coc.max_per_panel');
        $errors = [];

        // --- panel (Questioner Panel 0-8) ---
        $wantedPanels = [];
        foreach ($request->input('panels', []) as $pid => $uids) {
            $p = $panels->get((int) $pid);
            if (! $p) {
                continue;
            }
            $uids = collect($uids)->filter()->map(fn ($v) => (int) $v)->values();
            if ($uids->count() !== $uids->unique()->count()) {
                $errors[] = "{$p->label()}: personel yang sama dipilih dua kali.";
            }
            $uids = $uids->unique();
            if ($uids->count() > $max) {
                $errors[] = "{$p->label()}: maksimal {$max} personel.";
            }
            foreach ($uids as $uid) {
                $u = User::with('affiliations')->find($uid);
                $aff = $u ? $p->affiliationOf($u) : null;
                if (! $aff) {
                    $errors[] = "{$p->label()}: {$u?->name} bukan anggota CVE/AWO {$p->label()}.";

                    continue;
                }
                $wantedPanels[] = ['panel_id' => $p->id, 'user_id' => $uid, 'affiliation' => $aff];
            }
        }

        if ($errors) {
            throw ValidationException::withMessages(['panels' => $errors]);
        }

        DB::transaction(function () use ($document, $wantedPanels, $request) {
            $key = fn ($r) => $r['panel_id'].'-'.$r['user_id'];
            $existing = $document->panelAssignments->keyBy(fn ($a) => $a->panel_id.'-'.$a->user_id);
            $wanted = collect($wantedPanels)->keyBy($key);

            foreach ($existing as $k => $a) {
                if (! $wanted->has($k)) {
                    $a->delete();
                    ActivityLog::record('assignment.panel.removed', "Menghapus {$a->user->name} dari {$a->panel->label()} {$document->booking_number}", $document);
                }
            }
            foreach ($wanted as $k => $r) {
                if ($existing->has($k)) {
                    continue;
                }
                PanelAssignment::create($r + ['coc_document_id' => $document->id, 'assigned_by' => $request->user()->id]);
                $p = Panel::find($r['panel_id']);
                $u = User::find($r['user_id']);
                ActivityLog::record('assignment.panel', "Menugaskan {$u->name} pada {$p->label()} {$document->booking_number}", $document);
                CocNotification::send([$u->id], 'N-01', "Anda ditugaskan mengisi pertanyaan {$p->label()}, dokumen {$document->booking_number}.", $document);
            }

            // FR-10: Prepared/Verified/Approved By tidak dipilih manual, tetapi mengikuti penugasan panel di atas
            foreach ($this->workflow->syncSignoffFromPanels($document)->where('is_creator', false) as $p) {
                $label = PersonnelAssignment::KINDS[$p->kind];
                $u = User::find($p->user_id);
                ActivityLog::record('assignment.personnel', "Menetapkan {$u->name} sebagai {$label} {$document->booking_number}", $document);
                CocNotification::send([$u->id], 'N-02', "Anda ditetapkan sebagai {$label} pada dokumen {$document->booking_number}.", $document);
            }
            $this->workflow->refreshAssignmentStatus($document);
        });

        return redirect()->route('documents.show', $document)->with('ok', 'Penugasan tersimpan.');
    }
}
