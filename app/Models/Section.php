<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Bagian form, mis. "F. ALTERATION" (Form Minor) atau "D. RESULT OF TYPE DESIGN CHANGES ANALYSIS" (Form Major) */
class Section extends Model
{
    protected $fillable = ['template_id', 'code', 'title', 'subtitle', 'is_assignable', 'branch', 'sort_order'];
    protected $casts = ['is_assignable' => 'boolean'];

    public function template(): BelongsTo { return $this->belongsTo(Template::class); }
    public function criteria(): HasMany { return $this->hasMany(Criterion::class)->orderBy('sort_order'); }

    public function label(): string { return $this->code.'. '.$this->title; }
}
