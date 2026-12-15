<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Answer extends Model
{
    protected $fillable = ['coc_document_id', 'question_id', 'decision', 'justification', 'filled_by'];

    public const DECISIONS = ['yes' => 'Yes', 'no' => 'No', 'na' => 'N/A'];

    public function question(): BelongsTo { return $this->belongsTo(Question::class); }
    public function filler(): BelongsTo { return $this->belongsTo(User::class, 'filled_by'); }
}
