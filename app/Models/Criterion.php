<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Kriteria = pengelompokan pertanyaan dalam satu bagian, mis. "1. AIRFRAME MAJOR ALTERATION" */
class Criterion extends Model
{
    protected $table = 'criteria';
    protected $fillable = ['template_id', 'section_id', 'group_label', 'number', 'name', 'description', 'sort_order'];

    public function section(): BelongsTo { return $this->belongsTo(Section::class); }
    public function questions(): HasMany { return $this->hasMany(Question::class)->orderBy('sort_order'); }

    public function label(): string
    {
        return ($this->number ? $this->number.'. ' : '').$this->name;
    }
}
