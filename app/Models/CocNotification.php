<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CocNotification extends Model
{
    protected $fillable = ['user_id', 'coc_document_id', 'code', 'message', 'url', 'read_at'];
    protected $casts = ['read_at' => 'datetime'];

    public function document(): BelongsTo { return $this->belongsTo(CocDocument::class, 'coc_document_id'); }

    /** Kirim ke beberapa user sekaligus, tanpa duplikasi (Bagian 8.7) */
    public static function send(iterable $userIds, string $code, string $message, ?CocDocument $doc = null): void
    {
        foreach (collect($userIds)->unique()->filter() as $uid) {
            static::create([
                'user_id' => $uid,
                'coc_document_id' => $doc?->id,
                'code' => $code,
                'message' => $message,
                'url' => $doc ? route('documents.show', $doc) : null,
            ]);
        }
    }
}
