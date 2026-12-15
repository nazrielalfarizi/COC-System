<?php

namespace App\Models;

use App\Support\Status;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Dokumen CoC. form_type 'major' = Form Major EST/Form 248 (Template A, selalu dokumen pertama),
 * form_type 'minor' = Form Minor EST/Form 241 (Template B, dibuat sistem dari Form 248 berklasifikasi Minor).
 */
class CocDocument extends Model
{
    protected $fillable = [
        'booking_number', 'form_type', 'template_id', 'parent_document_id', 'serial_number', 'title',
        'revision', 'reason', 'product_type', 'approval_target', 'reference_number', 'change_kind',
        'change_kind_justification', 'created_date', 'process_status',
        'final_status', 'created_by', 'submitted_at', 'approved_at',
    ];

    protected $casts = ['created_date' => 'date', 'submitted_at' => 'datetime', 'approved_at' => 'datetime'];

    public function template(): BelongsTo
    {
        return $this->belongsTo(Template::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Form 241 -> Form 248 rujukannya */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_document_id');
    }

    /** Form 248 -> Form 241 yang dibuat sistem saat seluruh jawaban No/N/A */
    public function minorForm(): HasOne
    {
        return $this->hasOne(self::class, 'parent_document_id');
    }

    public function panelAssignments(): HasMany
    {
        return $this->hasMany(PanelAssignment::class);
    }

    public function personnel(): HasMany
    {
        return $this->hasMany(PersonnelAssignment::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(Approval::class)->orderBy('id');
    }

    public function archive(): HasOne
    {
        return $this->hasOne(Archive::class);
    }

    /** Usia Dokumen = hari ini − tanggal pembuatan (hari kalender, mulai 0) – FR-07/BR-06 */
    public function ageInDays(): int
    {
        $today = Carbon::now(config('coc.timezone'))->startOfDay();

        return (int) $this->created_date->copy()->startOfDay()->diffInDays($today, false);
    }

    public const CHANGE_KINDS = ['repair' => 'Yes / Repair', 'alteration' => 'No / Alteration'];

    /** Seluruh baris form (termasuk judul butir). Form Minor hanya memuat F atau G sesuai pilihan E. */
    public function questionsForForm()
    {
        return $this->template->orderedActiveQuestions($this->form_type === 'minor' ? $this->change_kind : null);
    }

    /** Pertanyaan yang dijawab (tanpa judul butir) */
    public function answerableQuestions()
    {
        return $this->questionsForForm()->filter(fn ($q) => $q->isAnswerable())->values();
    }

    /** Progres = pertanyaan wajib yang sudah ber-Decision / total pertanyaan wajib (asumsi butir 19) */
    public function progress(): array
    {
        $required = $this->answerableQuestions()->where('is_required', true)->pluck('id');
        $done = $this->answers()->whereIn('question_id', $required)->whereNotNull('decision')->count();
        $total = $required->count();

        return ['done' => $done, 'total' => $total, 'percent' => $total ? (int) round($done / $total * 100) : 0];
    }

    /** Panel 0-8 yang muncul pada pertanyaan form ini (unit penugasan) */
    public function formPanels()
    {
        return $this->answerableQuestions()->pluck('panel')->filter()->unique('id')->sortBy('number')->values();
    }

    public function assignedPanelCount(): int
    {
        $ids = $this->formPanels()->pluck('id');

        return $this->panelAssignments->pluck('panel_id')->unique()->intersect($ids)->count();
    }

    public function totalPanelCount(): int
    {
        return $this->formPanels()->count();
    }

    /** Panel yang ditugaskan ke user tertentu, mis. "Panel 3, Panel 7" */
    public function panelNamesFor(User $user): string
    {
        return $this->panelAssignments->where('user_id', $user->id)->map(fn ($a) => $a->panel)->filter()
            ->unique('id')->sortBy('number')->map->label()->implode(', ');
    }

    /** Hasil klasifikasi sesuai bagian H Form 241 / F Form 248 */
    public function classificationLabel(): ?string
    {
        if (! $this->final_status) {
            return null;
        }
        $fs = ucfirst($this->final_status);
        if ($this->form_type === 'minor' && $this->change_kind) {
            return "\"{$fs}\" ".($this->change_kind === 'repair' ? 'Repair' : 'Alteration').' Design';
        }

        return "{$fs} Changes to Type Design";
    }

    public function isEditable(): bool
    {
        return in_array($this->process_status, Status::EDITABLE, true) && ! $this->isSuperseded();
    }

    /** Form 241 tidak dilanjutkan karena Admin mengubah klasifikasi Form 248 rujukannya menjadi Major */
    public function isSuperseded(): bool
    {
        return $this->form_type === 'minor' && $this->parent?->final_status === 'major';
    }

    /** Rangkaian CoC: Form 248 (akar) beserta Form 241 lanjutannya bila ada */
    public function chain(): Collection
    {
        $root = $this->form_type === 'minor' && $this->parent ? $this->parent : $this;

        return collect([$root, $root->minorForm])->filter()->values();
    }

    /**
     * Dokumen tempat Approval Request rangkaian ini dicatat. Rangkaian Minor diajukan sekali dari Form 241,
     * sehingga riwayat persetujuan Form 248 berklasifikasi Minor ada di Form 241-nya.
     */
    public function approvalDocument(): self
    {
        if ($this->form_type === 'major' && $this->final_status === 'minor' && $this->minorForm) {
            return $this->minorForm;
        }

        return $this;
    }

    /** Seluruh dokumen aktif dalam rangkaian sudah disetujui, sehingga Mgr boleh menutupnya */
    public function isChainApproved(): bool
    {
        return $this->chain()->reject(fn (self $d) => $d->isSuperseded())
            ->every(fn (self $d) => $d->process_status === Status::DISETUJUI);
    }

    public function isClosed(): bool
    {
        return $this->process_status === Status::DITUTUP;
    }

    public function formLabel(): string
    {
        return $this->form_type === 'major' ? 'Form 248' : 'Form 241';
    }

    /** Nama lengkap form sesuai template, mis. "Form Major (EST/Form 248)" */
    public function formName(): string
    {
        return $this->form_type === 'major' ? 'Form Major (EST/Form 248)' : 'Form Minor (EST/Form 241)';
    }

    /**
     * Dokumen yang boleh dilihat user (NFR-03). Spv/Mgr (Admin) melihat semua dokumen; Staff, CVE, dan AWO
     * hanya dokumen yang ia buat (Prepared By) atau yang salah satu panelnya ditugaskan kepadanya.
     * Verified By/Approved By dan tugas persetujuan mengikuti penugasan panel, sehingga personel sign-off
     * yang tidak lagi ditugaskan pada panel tidak dapat membuka dokumen. Sama dengan DocumentAccess::canView().
     */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $q;
        }

        return $q->where(function ($w) use ($user) {
            $w->where('created_by', $user->id)
                ->orWhereHas('panelAssignments', fn ($p) => $p->where('user_id', $user->id));
        });
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        if (! $term) {
            return $q;
        }

        return $q->where(fn ($w) => $w->where('booking_number', 'like', "%$term%")
            ->orWhere('title', 'like', "%$term%")
            ->orWhere('serial_number', 'like', "%$term%"));
    }
}
