<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Answer;
use App\Models\Approval;
use App\Models\Archive;
use App\Models\CocDocument;
use App\Models\CocNotification;
use App\Models\PersonnelAssignment;
use App\Models\Template;
use App\Models\User;
use App\Support\Status;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Alur CoC sesuai Excel Role_and_CoC_Workflow_v.1 (sheet Flowchart "CoC Phase 2"):
 * Form 248 (Template A) selalu dibuat lebih dulu. Ada Yes di bagian D → Major → Approval Request.
 * Semua No/N/A → Minor → sistem membuat Form 241 (Template B) → Approval Request dari Form 241.
 * Approval Request: Verified By (CVE) memverifikasi lebih dulu, lalu Approved By (AWO) menyetujui.
 */
class WorkflowService
{
    public function __construct(private BookingNumberService $booking, private SerialNumberService $serial) {}

    /**
     * FR-05: dokumen pertama selalu Form Major EST/Form 248 dengan Template A aktif.
     * Booking Number & Serial Number dibuat otomatis; header A. Title, B. Reason, C. Product diisi pembuat.
     */
    public function createMajorForm(array $data, User $creator): CocDocument
    {
        $template = Template::activeOf('A');
        if (! $template) {
            throw ValidationException::withMessages(['title' => 'Belum ada Template A (Form Major EST/Form 248) yang aktif. Hubungi Admin.']);
        }

        return DB::transaction(function () use ($data, $creator, $template) {
            $doc = CocDocument::create($data + [
                'booking_number' => $this->booking->next(),
                'serial_number' => $this->serial->next(),
                'form_type' => 'major',
                'template_id' => $template->id,
                'created_date' => Carbon::now(config('coc.timezone'))->toDateString(),
                'process_status' => Status::BELUM_DITUGASKAN,
                'created_by' => $creator->id,
            ]);
            // BR-08: pembuat dokumen otomatis menjadi Prepared By
            PersonnelAssignment::create(['coc_document_id' => $doc->id, 'kind' => 'prepared', 'user_id' => $creator->id, 'is_creator' => true]);
            ActivityLog::record('document.created', "Membuat {$doc->formLabel()} {$doc->booking_number}", $doc);

            return $doc;
        });
    }

    /** Dipanggil setelah penugasan berubah: perpindahan status Belum -> Diberikan Penugasan (asumsi butir 24: minimal satu panel) */
    public function refreshAssignmentStatus(CocDocument $doc): void
    {
        $doc->load('panelAssignments');
        if ($doc->process_status === Status::BELUM_DITUGASKAN && $doc->panelAssignments->isNotEmpty()) {
            $doc->update(['process_status' => Status::DITUGASKAN]);
        } elseif ($doc->process_status === Status::DITUGASKAN && $doc->panelAssignments->isEmpty()) {
            $doc->update(['process_status' => Status::BELUM_DITUGASKAN]);
        }
    }

    /**
     * Personel sign-off mengikuti penugasan panel: Prepared By = pembuat dokumen (BR-08), Verified By = CVE
     * dan Approved By = AWO yang ditugaskan pada Questioner Panel form ini. Penugasan pada panel yang tidak
     * lagi muncul di form (mis. bagian E Form 241 diganti) diabaikan.
     *
     * @return Collection<int, PersonnelAssignment> personel yang baru ditambahkan
     */
    public function syncSignoffFromPanels(CocDocument $doc): Collection
    {
        $doc->load(['panelAssignments', 'personnel']);
        $formPanelIds = $doc->formPanels()->pluck('id')->all();
        $key = fn (string $kind, int $userId): string => "{$kind}-{$userId}";

        $wanted = collect([['kind' => 'prepared', 'user_id' => $doc->created_by]])
            ->merge($doc->panelAssignments
                ->filter(fn ($a) => in_array($a->panel_id, $formPanelIds, true) && isset(PersonnelAssignment::KIND_BY_AFFILIATION[$a->affiliation]))
                ->sortBy([['panel_id', 'asc'], ['id', 'asc']])
                ->map(fn ($a) => ['kind' => PersonnelAssignment::KIND_BY_AFFILIATION[$a->affiliation], 'user_id' => $a->user_id]))
            ->keyBy(fn ($row) => $key($row['kind'], $row['user_id']));
        $existing = $doc->personnel->keyBy(fn ($p) => $key($p->kind, $p->user_id));

        $existing->reject(fn ($p, $k) => $wanted->has($k))->each->delete();
        $added = $wanted->reject(fn ($row, $k) => $existing->has($k))
            ->map(fn ($row) => $doc->personnel()->create($row + ['is_creator' => $row['kind'] === 'prepared']))
            ->values();
        $doc->unsetRelation('personnel');

        return $added;
    }

    /**
     * Pesan bila penugasan panel belum memuat CVE (sumber Verified By) atau AWO (sumber Approved By);
     * null bila keduanya sudah ada.
     */
    public function signoffGap(CocDocument $doc): ?string
    {
        $affiliations = $doc->panelAssignments()->whereIn('panel_id', $doc->formPanels()->pluck('id'))->pluck('affiliation');
        $missing = collect(['cve' => ['Verified By', 'CVE'], 'awo' => ['Approved By', 'AWO']])
            ->reject(fn ($labels, $affiliation) => $affiliations->contains($affiliation));
        if ($missing->isEmpty()) {
            return null;
        }

        return 'Belum ada '.$missing->pluck(0)->implode(' dan ').': tugaskan minimal satu '.$missing->pluck(1)->implode(' dan satu ').' pada Questioner Panel.';
    }

    /** FR-12: simpan draft jawaban untuk pertanyaan yang diizinkan (sesuai panel penugasan) */
    public function saveAnswers(CocDocument $doc, User $user, array $input, array $allowedQuestionIds): int
    {
        $questions = $doc->template->activeQuestions()->where('is_heading', false)->whereIn('id', $allowedQuestionIds)->get()->keyBy('id');
        $count = 0;
        DB::transaction(function () use ($doc, $user, $input, $questions, &$count) {
            foreach ($input as $qid => $row) {
                if (! $questions->has((int) $qid)) {
                    continue; // panel di luar kewenangan: diabaikan (dicek juga di controller)
                }
                $decision = $row['decision'] ?? null;
                $decision = in_array($decision, ['yes', 'no', 'na'], true) ? $decision : null;
                $answer = Answer::firstOrNew(['coc_document_id' => $doc->id, 'question_id' => (int) $qid]);
                $answer->fill(['decision' => $decision, 'justification' => trim($row['justification'] ?? '') ?: null]);
                if ($answer->isDirty()) {
                    $answer->filled_by = $user->id;
                    $answer->save();
                    $count++;
                }
            }
            if ($count && in_array($doc->process_status, [Status::BELUM_DITUGASKAN, Status::DITUGASKAN], true)) {
                $doc->update(['process_status' => Status::MENGERJAKAN]);
            }
        });
        if ($count) {
            ActivityLog::record('answers.saved', "Menyimpan {$count} jawaban pada {$doc->booking_number}", $doc);
        }

        return $count;
    }

    /** Validasi kelengkapan: pertanyaan wajib harus punya Decision, Justification wajib sesuai konfigurasi */
    public function missingAnswers(CocDocument $doc): array
    {
        $answers = $doc->answers()->get()->keyBy('question_id');
        $needJust = config('coc.justification_required_for', []);
        $missing = [];
        if ($doc->form_type === 'minor' && ! $doc->change_kind) {
            $missing[] = 'E. Classification of Alteration and Repair: pilih Yes/Repair atau No/Alteration';

            return $missing;
        }
        foreach ($doc->answerableQuestions() as $q) {
            $a = $answers->get($q->id);
            if ($q->is_required && (! $a || ! $a->decision)) {
                $missing[] = $q->locationLabel().': Decision belum dipilih';
            } elseif ($a && $a->decision && in_array($a->decision, $needJust, true) && ! $a->justification) {
                $missing[] = $q->locationLabel().': Justification wajib untuk jawaban '.Answer::DECISIONS[$a->decision];
            }
        }

        return $missing;
    }

    /**
     * FR-13/FR-14: kirim form. Klasifikasi Major bila ada minimal satu Yes pada pertanyaan form
     * (Form 248: bagian D; Form 241: bagian F atau G sesuai pilihan E). Jawaban kosong tidak dianggap
     * No/N/A karena sudah ditolak oleh validasi kelengkapan.
     * Mengembalikan Form 241 yang dibuat sistem bila Form 248 berklasifikasi Minor.
     */
    public function submit(CocDocument $doc, User $user): ?CocDocument
    {
        if (! $doc->isEditable()) {
            throw ValidationException::withMessages(['form' => 'Dokumen tidak dalam tahap pengisian.']);
        }
        $missing = $this->missingAnswers($doc);
        if ($missing) {
            throw ValidationException::withMessages(['form' => $missing]);
        }

        $hasYes = $doc->answers()->where('decision', 'yes')
            ->whereIn('question_id', $doc->answerableQuestions()->pluck('id'))->exists();
        $final = $hasYes ? 'major' : 'minor';
        $existingMinor = $doc->form_type === 'major' ? $doc->minorForm : null;

        // Form 248 yang sudah melahirkan Form 241 tidak boleh berubah menjadi Major tanpa Admin
        if ($existingMinor && $final === 'major' && ! $user->isAdmin()) {
            throw ValidationException::withMessages(['classification' => "Form 241 {$existingMinor->booking_number} sudah dibuat dari Form 248 ini, sehingga klasifikasi tidak dapat diubah menjadi Major tanpa Admin. Hubungi Admin."]);
        }
        // Dokumen yang diajukan persetujuannya sendiri (Form 248 Major, Form 241) butuh Verified By & Approved By;
        // dicek sebelum dikirim karena penugasan tidak bisa diubah lagi setelahnya.
        if (($doc->form_type === 'minor' || $final === 'major') && $gap = $this->signoffGap($doc)) {
            throw ValidationException::withMessages(['signoff' => $gap]);
        }

        return DB::transaction(function () use ($doc, $final, $existingMinor) {
            $doc->update(['final_status' => $final, 'process_status' => Status::PENGISIAN_SELESAI, 'submitted_at' => now()]);

            $minor = null;
            if ($doc->form_type === 'major' && $final === 'minor' && ! $existingMinor) {
                $minor = $this->createMinorFormFrom($doc);
            }

            $summary = "Mengirim {$doc->formLabel()} {$doc->booking_number}; status akhir ".strtoupper($final);
            ActivityLog::record('form.submitted', $minor ? "{$summary}; dilanjutkan ke Form 241 {$minor->booking_number}" : $summary, $doc);
            if ($existingMinor && $final === 'major') {
                foreach ([$doc, $existingMinor] as $subject) {
                    ActivityLog::record('classification.changed', "Admin mengubah klasifikasi Form 248 {$doc->booking_number} menjadi Major; Form 241 {$existingMinor->booking_number} tidak dilanjutkan", $subject);
                }
            }
            // N-04
            CocNotification::send([$doc->created_by], 'N-04',
                "Pengisian dokumen {$doc->booking_number} selesai; status akhir ".ucfirst($final).'.', $doc);

            return $minor;
        });
    }

    /**
     * FR-14: Form 248 berklasifikasi Minor dilanjutkan ke Form Minor EST/Form 241 (Template B):
     * dokumen baru, Booking Number baru, Serial Number sama, D. Reference = Booking Number Form 248.
     */
    protected function createMinorFormFrom(CocDocument $major): CocDocument
    {
        $template = Template::activeOf('B');
        if (! $template) {
            throw ValidationException::withMessages(['form' => 'Belum ada Template B (Form Minor EST/Form 241) yang aktif. Hubungi Admin.']);
        }
        $minor = CocDocument::create([
            'booking_number' => $this->booking->next(),
            'form_type' => 'minor',
            'template_id' => $template->id,
            'parent_document_id' => $major->id,
            'serial_number' => $major->serial_number,
            'reference_number' => $major->booking_number,
            'title' => $major->title,
            'revision' => $major->revision,
            'reason' => $major->reason,
            'product_type' => $major->product_type,
            'approval_target' => $major->approval_target,
            'created_date' => Carbon::now(config('coc.timezone'))->toDateString(),
            'process_status' => Status::BELUM_DITUGASKAN,
            'created_by' => $major->created_by,
        ]);

        // Asumsi butir 26: penugasan panel hanya disalin untuk panel yang juga muncul di Form 241;
        // panel lain dilengkapi Staff/Admin.
        if (config('coc.copy_assignments_to_minor')) {
            $minorPanels = $minor->formPanels()->pluck('id')->all();
            foreach ($major->panelAssignments as $a) {
                if (in_array($a->panel_id, $minorPanels, true)) {
                    $minor->panelAssignments()->create($a->only(['panel_id', 'user_id', 'affiliation', 'assigned_by']));
                }
            }
        }
        // BR-08: pembuat Form 248 menjadi Prepared By; Verified/Approved By mengikuti panel Form 241
        $this->syncSignoffFromPanels($minor);
        $this->refreshAssignmentStatus($minor);

        ActivityLog::record('minor.created', "Sistem membuat Form 241 {$minor->booking_number} dari Form 248 {$major->booking_number}", $minor);
        // N-03: Staff/Admin melengkapi penugasan dan memilih bagian E
        $recipients = collect([$major->created_by])->merge($major->panelAssignments->pluck('user_id'))
            ->merge(User::where('role', 'admin')->pluck('id'));
        CocNotification::send($recipients, 'N-03',
            "Form 241 {$minor->booking_number} dibuat dari Form 248 {$major->booking_number} (klasifikasi Minor); lengkapi penugasan dan pilih bagian E.", $minor);

        return $minor;
    }

    /**
     * Hambatan Approval Request dari sisi alur, atau null bila dokumen boleh diajukan.
     * Rangkaian Major diajukan dari Form 248; rangkaian Minor diajukan sekali dari Form 241.
     */
    public function approvalRequestBlocker(CocDocument $doc): ?string
    {
        if ($doc->process_status !== Status::PENGISIAN_SELESAI) {
            return 'Permintaan persetujuan hanya bisa diajukan setelah pengisian selesai.';
        }
        if ($doc->form_type === 'major' && $doc->final_status === 'minor') {
            $minor = $doc->minorForm;

            return 'Form 248 berklasifikasi Minor dilanjutkan ke Form 241'.($minor ? " {$minor->booking_number}" : '').'; ajukan persetujuan dari Form 241.';
        }
        if ($doc->isSuperseded()) {
            return "Form 248 {$doc->parent->booking_number} berklasifikasi Major, sehingga Form 241 ini tidak dilanjutkan.";
        }
        if ($doc->form_type === 'minor' && $doc->parent && $doc->parent->process_status !== Status::PENGISIAN_SELESAI) {
            return "Kirim ulang Form 248 {$doc->parent->booking_number} terlebih dahulu.";
        }

        return null;
    }

    /**
     * FR-17: Approval Request. Personel sign-off diselaraskan dulu dengan penugasan panel (dokumen lama bisa
     * masih memuat pilihan manual), lalu tahap 1 = tugas verifikasi untuk seluruh Verified By (CVE).
     */
    public function requestApproval(CocDocument $doc): void
    {
        if ($blocker = $this->approvalRequestBlocker($doc)) {
            throw ValidationException::withMessages(['approval' => $blocker]);
        }
        if ($gap = $this->signoffGap($doc)) {
            throw ValidationException::withMessages(['approval' => $gap]);
        }
        $this->syncSignoffFromPanels($doc);
        $verifiers = $doc->personnel()->where('kind', 'verified')->pluck('user_id');

        DB::transaction(function () use ($doc, $verifiers) {
            $round = (int) $doc->approvals()->max('round') + 1;
            foreach ($verifiers as $uid) {
                Approval::create(['coc_document_id' => $doc->id, 'round' => $round, 'kind' => 'verified', 'user_id' => $uid, 'action' => 'pending']);
            }
            $doc->update(['process_status' => Status::MENUNGGU_VERIFIKASI]);
            ActivityLog::record('approval.requested', "Mengajukan persetujuan {$doc->booking_number} (putaran {$round}); menunggu verifikasi CVE", $doc);
            CocNotification::send($verifiers, 'N-05', "Dokumen {$doc->booking_number} menunggu verifikasi Anda sebagai Verified By.", $doc);
        });
    }

    /**
     * FR-17: CVE (Verified By) memverifikasi lebih dulu; setelah semuanya memverifikasi, tugas untuk
     * AWO (Approved By) dibuat. Penolakan di tahap mana pun mengembalikan dokumen untuk revisi (BR-20).
     */
    public function act(CocDocument $doc, User $user, string $action, ?string $comment): void
    {
        $approval = $doc->approvals()->where('user_id', $user->id)->where('action', 'pending')->first();
        $stage = match ($doc->process_status) {
            Status::MENUNGGU_VERIFIKASI => 'verified',
            Status::MENUNGGU_PERSETUJUAN => 'approved',
            default => null,
        };
        if (! $approval || $approval->kind !== $stage) {
            throw ValidationException::withMessages(['approval' => 'Tidak ada tugas verifikasi atau persetujuan aktif untuk Anda pada dokumen ini.']);
        }
        if ($action === 'reject' && ! trim((string) $comment)) {
            throw ValidationException::withMessages(['comment' => 'Isi alasan agar pembuat dokumen tahu apa yang perlu direvisi.']);
        }

        DB::transaction(function () use ($doc, $user, $action, $comment, $approval) {
            $approval->update(['action' => $action, 'comment' => $comment, 'acted_at' => now()]);
            $verb = match ([$approval->kind, $action]) {
                ['verified', 'approve'] => 'memverifikasi',
                ['verified', 'reject'] => 'menolak verifikasi',
                ['approved', 'approve'] => 'menyetujui',
                default => 'tidak menyetujui',
            };
            ActivityLog::record("approval.{$approval->kind}.{$action}", "{$user->name} {$verb} {$doc->booking_number}", $doc);
            CocNotification::send([$doc->created_by], 'N-06', "{$user->name} {$verb} dokumen {$doc->booking_number}.", $doc);

            if ($action === 'reject') {
                $this->returnForRevision($doc, $approval->round);

                return;
            }

            $stageApprovals = $doc->approvals()->where('round', $approval->round)->where('kind', $approval->kind)->get();
            if ($approval->kind === 'verified') {
                if ($stageApprovals->every(fn ($a) => $a->action === 'approve')) {
                    $this->startApprovalStage($doc, $approval->round);
                }

                return;
            }

            $done = config('coc.approval_rule') === 'any' || $stageApprovals->every(fn ($a) => $a->action === 'approve');
            if ($done) {
                $doc->approvals()->where('round', $approval->round)->where('action', 'pending')->delete();
                $this->approveChain($doc);
            }
        });
    }

    /** Tahap 2: setelah seluruh Verified By memverifikasi, tugas persetujuan dibuat untuk Approved By (AWO) */
    private function startApprovalStage(CocDocument $doc, int $round): void
    {
        $approvers = $doc->personnel()->where('kind', 'approved')->pluck('user_id');
        foreach ($approvers as $uid) {
            Approval::create(['coc_document_id' => $doc->id, 'round' => $round, 'kind' => 'approved', 'user_id' => $uid, 'action' => 'pending']);
        }
        $doc->update(['process_status' => Status::MENUNGGU_PERSETUJUAN]);
        ActivityLog::record('approval.stage', "Verifikasi CVE {$doc->booking_number} selesai; menunggu persetujuan AWO", $doc);
        CocNotification::send($approvers, 'N-05', "Dokumen {$doc->booking_number} sudah diverifikasi CVE dan menunggu persetujuan Anda sebagai Approved By.", $doc);
    }

    /** BR-20: kembali ke Master CoC Database untuk revisi. Rangkaian Minor: Form 248 rujukannya ikut dikembalikan. */
    private function returnForRevision(CocDocument $doc, int $round): void
    {
        $doc->approvals()->where('round', $round)->where('action', 'pending')->delete();
        $doc->update(['process_status' => Status::PERLU_REVISI]);

        $parent = $doc->form_type === 'minor' ? $doc->parent : null;
        if ($parent && $parent->process_status === Status::PENGISIAN_SELESAI) {
            $parent->update(['process_status' => Status::PERLU_REVISI]);
            ActivityLog::record('document.returned', "Form 248 {$parent->booking_number} ikut dikembalikan untuk revisi bersama Form 241 {$doc->booking_number}", $parent);
        }
    }

    /** FR-18/FR-19: dokumen disetujui lalu diarsipkan. Rangkaian Minor: Form 248 rujukannya ikut disetujui & diarsipkan. */
    private function approveChain(CocDocument $doc): void
    {
        $doc->update(['process_status' => Status::DISETUJUI, 'approved_at' => now()]);
        $this->archive($doc->fresh());

        $parent = $doc->form_type === 'minor' ? $doc->parent : null;
        if ($parent && $parent->process_status === Status::PENGISIAN_SELESAI) {
            $parent->update(['process_status' => Status::DISETUJUI, 'approved_at' => now()]);
            ActivityLog::record('document.approved', "Form 248 {$parent->booking_number} disetujui bersama Form 241 {$doc->booking_number}", $parent);
            $this->archive($parent->fresh());
        }
    }

    /** Mgr menutup rangkaian CoC yang sudah disetujui (close loop); dicatat di log aktivitas */
    public function close(CocDocument $doc): void
    {
        if (! $doc->isChainApproved()) {
            throw ValidationException::withMessages(['close' => 'Hanya rangkaian CoC yang seluruh dokumennya sudah disetujui yang dapat ditutup.']);
        }

        DB::transaction(function () use ($doc) {
            foreach ($doc->chain() as $d) {
                $d->update(['process_status' => Status::DITUTUP]);
                ActivityLog::record('document.closed', "Menutup CoC (close loop) {$d->formLabel()} {$d->booking_number}", $d);
            }
        });
    }

    /** FR-18/FR-19: generate PDF dari data sistem dan pindahkan ke Finished CoC Database */
    public function archive(CocDocument $doc): Archive
    {
        $existing = $doc->archive;
        $version = $existing ? $existing->file_version + 1 : 1;
        $path = 'archives/'.str_replace('/', '-', $doc->booking_number)."_v{$version}.pdf";
        Storage::disk('local')->put($path, $this->renderPdf($doc)->output());

        $archive = Archive::updateOrCreate(['coc_document_id' => $doc->id], [
            'file_path' => $path,
            'file_version' => $version,
            'archived_at' => now(),
            'metadata' => ['final_status' => $doc->final_status, 'serial_number' => $doc->serial_number],
        ]);
        ActivityLog::record('document.archived', "Mengarsipkan {$doc->booking_number} ke Finished CoC Database", $doc);

        return $archive;
    }

    public function renderPdf(CocDocument $doc)
    {
        $doc->load(['template.sections', 'creator', 'parent', 'minorForm.approvals', 'personnel.user', 'answers', 'approvals']);
        $questions = $doc->questionsForForm()->groupBy(fn ($q) => $q->criterion->section_id)->map(fn ($g) => $g->groupBy('criterion_id'));
        $answers = $doc->answers->keyBy('question_id');
        $signoffs = $this->signoffSheet($doc);

        return Pdf::loadView('pdf.document', compact('doc', 'questions', 'answers', 'signoffs'))->setPaper('a4');
    }

    /**
     * Isi bagian APPROVAL pada PDF: personel sign-off per kelompok (Prepared/Verified/Approved By) beserta waktu
     * tanda tangannya. Tanda tangan baru ada setelah tindakannya tercatat di sistem: Prepared By saat form dikirim
     * (dan tidak sedang dikembalikan untuk revisi), Verified By dan Approved By saat memverifikasi/menyetujui pada
     * putaran persetujuan terakhir yang tidak ditolak. Rangkaian Minor memakai riwayat persetujuan Form 241.
     *
     * @return array<string, list<array{user: User|null, signed_at: Carbon|null}>>
     */
    public function signoffSheet(CocDocument $doc): array
    {
        $doc->loadMissing('personnel.user');
        $approvals = $doc->approvalDocument()->approvals;
        $lastRound = $approvals->where('round', $approvals->max('round'));
        $roundStands = $lastRound->doesntContain('action', 'reject');
        $preparedAt = $doc->isEditable() ? null : $doc->submitted_at;

        return collect(PersonnelAssignment::KINDS)->map(fn (string $label, string $kind) => $doc->personnel
            ->where('kind', $kind)->sortBy('id')
            ->map(fn (PersonnelAssignment $person) => [
                'user' => $person->user,
                'signed_at' => match (true) {
                    $kind === 'prepared' => $preparedAt,
                    $roundStands => $lastRound->where('kind', $kind)->where('user_id', $person->user_id)->firstWhere('action', 'approve')?->acted_at,
                    default => null,
                },
            ])->values()->all())->all();
    }
}
