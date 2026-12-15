<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Approval extends Model
{
    protected $fillable = ['coc_document_id', 'round', 'kind', 'user_id', 'action', 'comment', 'acted_at'];

    protected $casts = ['acted_at' => 'datetime'];

    /** Tahap persetujuan: Verified By (CVE) lebih dulu, lalu Approved By (AWO) */
    public const KINDS = ['verified' => 'Verifikasi', 'approved' => 'Persetujuan'];

    public function kindLabel(): string
    {
        return self::KINDS[$this->kind] ?? '-';
    }

    /** Label hasil tindakan, mis. "Diverifikasi" atau "Tidak disetujui" */
    public function actionLabel(): string
    {
        return match ($this->action) {
            'pending' => 'Menunggu',
            'approve' => $this->kind === 'verified' ? 'Diverifikasi' : 'Disetujui',
            default => $this->kind === 'verified' ? 'Verifikasi ditolak' : 'Tidak disetujui',
        };
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(CocDocument::class, 'coc_document_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
