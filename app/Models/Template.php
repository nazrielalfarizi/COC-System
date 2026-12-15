<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Template extends Model
{
    protected $fillable = ['type', 'form_code', 'name', 'version', 'status', 'published_at', 'created_by'];
    protected $casts = ['published_at' => 'datetime'];

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('sort_order');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(Section::class)->orderBy('sort_order');
    }

    public function criteria(): HasMany
    {
        return $this->hasMany(Criterion::class);
    }

    /**
     * Pertanyaan aktif berurutan: bagian → kriteria → urutan.
     * $branch (Form Minor): 'alteration' hanya bagian F, 'repair' hanya bagian G; null = semua bagian.
     */
    public function orderedActiveQuestions(?string $branch = null)
    {
        return $this->activeQuestions()->with(['criterion.section', 'panel'])->get()
            ->filter(fn ($q) => ! $branch || ! $q->criterion->section->branch || $q->criterion->section->branch === $branch)
            ->sortBy(fn ($q) => sprintf('%05d-%05d-%05d', $q->criterion->section->sort_order, $q->criterion->sort_order, $q->sort_order))
            ->values();
    }

    public function activeQuestions(): HasMany
    {
        return $this->questions()->where('is_active', true);
    }

    public function documents(): HasMany { return $this->hasMany(CocDocument::class); }

    public static function activeOf(string $type): ?self
    {
        return static::where('type', $type)->where('status', 'active')->first();
    }

    public function typeLabel(): string
    {
        return $this->type === 'A' ? 'Template A · Form Major' : 'Template B · Form Minor';
    }

    public function versionLabel(): string
    {
        return $this->form_code.' v'.$this->version;
    }
}
