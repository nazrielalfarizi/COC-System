<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Archive extends Model
{
    protected $fillable = ['coc_document_id', 'file_path', 'file_version', 'archived_at', 'metadata'];
    protected $casts = ['archived_at' => 'datetime', 'metadata' => 'array'];

    public function document(): BelongsTo { return $this->belongsTo(CocDocument::class, 'coc_document_id'); }
}
