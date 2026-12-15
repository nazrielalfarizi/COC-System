<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Panel extends Model
{
    protected $fillable = ['number', 'name'];

    public function affiliations(): HasMany { return $this->hasMany(UserAffiliation::class); }

    public function label(): string { return 'Panel '.$this->number; }

    /** Personel CVE/AWO panel ini yang boleh ditugaskan */
    public function eligibleUsers()
    {
        return User::where('is_active', true)
            ->whereHas('affiliations', fn ($q) => $q->whereIn('type', ['cve', 'awo'])->where('panel_id', $this->id))
            ->with('affiliations')->orderBy('name')->get();
    }

    /** Afiliasi (cve/awo) user pada panel ini, atau null bila bukan anggota */
    public function affiliationOf(User $user): ?string
    {
        $aff = $user->affiliations->first(fn ($a) => in_array($a->type, ['cve', 'awo']) && $a->panel_id === $this->id);
        return $aff?->type;
    }
}
