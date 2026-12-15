<?php

namespace App\Services;

use App\Models\Approval;
use App\Models\CocDocument;
use App\Models\User;

/**
 * Otorisasi di sisi server (NFR-02, NFR-03, FR-11). Semua controller memanggil kelas ini
 * sehingga akses langsung lewat URL tetap ditolak walaupun menu disembunyikan.
 */
class DocumentAccess
{
    /**
     * Spv/Mgr (Admin) melihat semua dokumen; Staff, CVE, dan AWO hanya dokumen yang ia buat
     * atau yang salah satu panelnya ditugaskan kepadanya. Sama dengan CocDocument::scopeVisibleTo().
     */
    public function canView(User $u, CocDocument $d): bool
    {
        return $u->isAdmin()
            || $d->created_by === $u->id
            || $d->panelAssignments->contains('user_id', $u->id);
    }

    /**
     * Dokumen lain dalam rangkaian CoC yang boleh dibuka user, sehingga halaman dokumen hanya menautkan
     * Form 248 asal atau Form 241 lanjutan yang juga ditugaskan kepadanya.
     *
     * @return array{parent: bool, minor: bool}
     */
    public function chainLinks(User $u, CocDocument $d): array
    {
        return [
            'parent' => $d->parent !== null && $this->canView($u, $d->parent),
            'minor' => $d->minorForm !== null && $this->canView($u, $d->minorForm),
        ];
    }

    /** Admin & Staff yang terkait dokumen: mengelola draf (Matriks 3.3) */
    public function canManage(User $u, CocDocument $d): bool
    {
        return $u->isAdmin() || ($u->hasAffiliation('staff') && $this->canView($u, $d));
    }

    /**
     * Penugasan panel & personel sign-off (sheet Role): Spv/Mgr untuk semua dokumen,
     * Staff untuk dokumen yang ia buat atau ia terlibat di dalamnya.
     */
    public function canAssign(User $u, CocDocument $d): bool
    {
        return $this->canManage($u, $d);
    }

    /** Panel yang ditugaskan ke user pada dokumen ini (CVE/AWO mengisi pertanyaan "Questioner Panel n") */
    public function assignedPanelIds(User $u, CocDocument $d): array
    {
        return $d->panelAssignments->where('user_id', $u->id)->pluck('panel_id')->unique()->values()->all();
    }

    /** ID pertanyaan yang boleh diisi user. Admin/Staff terkait: semua; CVE/AWO: hanya panel yang ditugaskan. */
    public function fillableQuestionIds(User $u, CocDocument $d): array
    {
        $qs = $d->answerableQuestions();
        if (! $this->canManage($u, $d)) {
            $panels = $this->assignedPanelIds($u, $d);
            $qs = $qs->filter(fn ($q) => in_array($q->panel_id, $panels, true));
        }

        return $qs->pluck('id')->values()->all();
    }

    public function canFill(User $u, CocDocument $d): bool
    {
        return $d->isEditable() && ($this->canManage($u, $d) || count($this->assignedPanelIds($u, $d)) > 0);
    }

    /** Tugas verifikasi (Verified By) atau persetujuan (Approved By) yang sedang menunggu tindakan user */
    public function pendingApproval(User $u, CocDocument $d): ?Approval
    {
        return $d->approvals->where('user_id', $u->id)->where('action', 'pending')->first();
    }

    public function canApprove(User $u, CocDocument $d): bool
    {
        return $this->pendingApproval($u, $d) !== null;
    }

    /** Hanya Mgr yang menutup rangkaian CoC yang seluruhnya sudah disetujui */
    public function canClose(User $u, CocDocument $d): bool
    {
        return $u->isManager() && $d->isChainApproved();
    }
}
