<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Question extends Model
{
    protected $fillable = ['template_id', 'criterion_id', 'number', 'text', 'panel_id', 'level', 'is_heading', 'sort_order', 'is_required', 'is_active'];
    protected $casts = ['is_required' => 'boolean', 'is_active' => 'boolean', 'is_heading' => 'boolean', 'level' => 'integer'];

    public function template(): BelongsTo { return $this->belongsTo(Template::class); }
    public function criterion(): BelongsTo { return $this->belongsTo(Criterion::class); }
    public function panel(): BelongsTo { return $this->belongsTo(Panel::class); }

    /** Pertanyaan yang punya kolom Decision/Justification (judul butir tidak dijawab) */
    public function isAnswerable(): bool { return ! $this->is_heading; }

    /** Label lokasi untuk pesan validasi */
    public function locationLabel(): string
    {
        $c = $this->criterion;
        return $c->section->code.'. '.ucwords(strtolower($c->name)).' · '.$this->number;
    }
}
