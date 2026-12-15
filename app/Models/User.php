<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['nik', 'sso_id', 'name', 'email', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean'];
    }

    public function affiliations(): HasMany
    {
        return $this->hasMany(UserAffiliation::class);
    }

    public function cocNotifications(): HasMany
    {
        return $this->hasMany(CocNotification::class)->latest();
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** SE2K Mgr: Admin yang membuka Pengaturan dan menutup CoC (close loop) */
    public function isManager(): bool
    {
        return $this->isAdmin() && $this->hasAffiliation('mgr');
    }

    public function hasAffiliation(string $type, ?int $panelId = null): bool
    {
        return $this->affiliations->contains(fn ($a) => $a->type === $type && ($panelId === null || $a->panel_id === $panelId));
    }

    /** Staff, Admin, atau CVE boleh membuat dokumen CoC baru (Flowchart CoC Phase 2) */
    public function canAuthor(): bool
    {
        return $this->isAdmin() || $this->hasAffiliation('staff') || $this->hasAffiliation('cve');
    }

    /**
     * Admin (Spv/Mgr) mengatur penugasan semua dokumen; Staff hanya dokumen yang ia buat atau ia terlibat
     * di dalamnya (sheet Role). Pemeriksaan per dokumen ada di DocumentAccess::canAssign().
     */
    public function canAssignPersonnel(): bool
    {
        return $this->isAdmin() || $this->hasAffiliation('staff');
    }

    public function panelIdsFor(string $type): array
    {
        return $this->affiliations->where('type', $type)->pluck('panel_id')->filter()->values()->all();
    }

    public function affiliationLabels(): array
    {
        return $this->affiliations->map(fn ($a) => (in_array($a->type, ['staff', 'spv', 'mgr']) ? 'SE2K '.ucfirst($a->type) : strtoupper($a->type))
            .($a->panel ? ' ['.$a->panel->number.']' : ''))->all();
    }

    public function unreadNotificationCount(): int
    {
        return $this->cocNotifications()->whereNull('read_at')->count();
    }
}
