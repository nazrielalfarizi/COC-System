<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersonnelAssignment extends Model
{
    protected $fillable = ['coc_document_id', 'kind', 'user_id', 'is_creator'];

    protected $casts = ['is_creator' => 'boolean'];

    public const KINDS = ['prepared' => 'Prepared By', 'verified' => 'Verified By', 'approved' => 'Approved By'];

    /** Afiliasi penugasan panel → kelompok sign-off: CVE menjadi Verified By, AWO menjadi Approved By */
    public const KIND_BY_AFFILIATION = ['cve' => 'verified', 'awo' => 'approved'];

    public function document(): BelongsTo
    {
        return $this->belongsTo(CocDocument::class, 'coc_document_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
