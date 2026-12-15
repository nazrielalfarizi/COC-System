<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Criterion;
use App\Models\Question;
use App\Models\Template;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * FR-03/FR-04 Manajemen Form. Template yang sudah dipublikasikan tidak bisa diedit:
 * Admin membuat versi baru (salinan), mengubahnya, lalu mempublikasikan. Dokumen lama
 * tetap menunjuk ke versi template saat ia dibuat (BR-17, NFR-05).
 */
class TemplateController extends Controller
{
    public function index()
    {
        $templates = Template::withCount(['questions', 'documents'])->orderBy('type')->orderByDesc('version')->get()->groupBy('type');
        return view('templates.index', compact('templates'));
    }

    public function show(Request $request, Template $template)
    {
        $template->load('sections.criteria');
        $criteria = $template->sections->flatMap->criteria;
        $current = $criteria->firstWhere('id', (int) $request->kriteria) ?? $criteria->first();
        $questions = $current ? $current->questions()->with('panel')->get() : collect();
        $panels = \App\Models\Panel::orderBy('number')->get();
        $counts = $template->questions()->selectRaw('criterion_id, count(*) c')->groupBy('criterion_id')->pluck('c', 'criterion_id');
        return view('templates.show', compact('template', 'current', 'questions', 'counts', 'panels'));
    }

    public function preview(Template $template)
    {
        $questions = $template->orderedActiveQuestions()->groupBy(fn ($q) => $q->criterion->section_id)->map(fn ($g) => $g->groupBy('criterion_id'));
        $template->load('sections');
        return view('templates.preview', compact('template', 'questions'));
    }

    public function newVersion(Request $request, Template $template)
    {
        if ($draft = Template::where('type', $template->type)->where('status', 'draft')->first()) {
            return redirect()->route('templates.show', $draft)->with('err', 'Masih ada versi draft untuk template ini. Lanjutkan versi tersebut.');
        }
        $new = DB::transaction(function () use ($template, $request) {
            $new = Template::create([
                'type' => $template->type, 'form_code' => $template->form_code, 'name' => $template->name,
                'version' => Template::where('type', $template->type)->max('version') + 1,
                'status' => 'draft', 'created_by' => $request->user()->id,
            ]);
            $template->load('sections.criteria.questions');
            foreach ($template->sections as $sec) {
                $newSec = $new->sections()->create($sec->only(['code', 'title', 'subtitle', 'is_assignable', 'branch', 'sort_order']));
                foreach ($sec->criteria as $c) {
                    $newC = $newSec->criteria()->create($c->only(['group_label', 'number', 'name', 'description', 'sort_order']) + ['template_id' => $new->id]);
                    foreach ($c->questions as $q) {
                        $newC->questions()->create($q->only(['number', 'text', 'panel_id', 'level', 'is_heading', 'sort_order', 'is_required', 'is_active']) + ['template_id' => $new->id]);
                    }
                }
            }
            return $new;
        });
        ActivityLog::record('template.version', "Membuat draft {$new->versionLabel()}", $new);
        return redirect()->route('templates.show', $new)->with('ok', "Draft versi {$new->version} dibuat. Ubah pertanyaan lalu publikasikan.");
    }

    public function publish(Template $template)
    {
        abort_unless($template->status === 'draft', 422, 'Hanya versi draft yang dapat dipublikasikan.');
        DB::transaction(function () use ($template) {
            Template::where('type', $template->type)->where('status', 'active')->update(['status' => 'retired']);
            $template->update(['status' => 'active', 'published_at' => now()]);
        });
        ActivityLog::record('template.published', "Mempublikasikan {$template->versionLabel()}", $template);
        return back()->with('ok', "{$template->versionLabel()} aktif. Dokumen baru akan memakai versi ini; dokumen lama tidak berubah.");
    }

    private function ensureDraft(Template $t): void
    {
        abort_unless($t->status === 'draft', 422, 'Template yang sudah dipublikasikan tidak bisa diedit. Buat versi baru terlebih dahulu.');
    }

    private function panelId($number): ?int
    {
        $number = trim((string) $number);
        return $number === '' ? null : \App\Models\Panel::where('number', (int) $number)->value('id');
    }

    /** Uploader: impor CSV kolom nomor,pertanyaan,panel,wajib,tingkat,judul ke kriteria terpilih pada versi draft */
    public function import(Request $request, Template $template, Criterion $criterion)
    {
        $this->ensureDraft($template);
        abort_unless($criterion->template_id === $template->id, 404);
        $request->validate(['file' => 'required|file|mimes:csv,txt|max:2048']);
        $rows = array_map('str_getcsv', file($request->file('file')->getRealPath(), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
        $added = 0;
        foreach ($rows as $i => $r) {
            [$num, $text, $panel, $req, $level, $heading] = array_pad($r, 6, '');
            if ($i === 0 && strtolower(trim($num)) === 'nomor') continue; // header
            if (trim((string) $text) === '') continue;
            $isHeading = (bool) (int) $heading;
            $criterion->questions()->create([
                'template_id' => $template->id, 'number' => trim($num), 'text' => trim($text),
                'panel_id' => $isHeading ? null : $this->panelId($panel),
                'level' => (int) $level, 'is_heading' => $isHeading,
                'is_required' => ! $isHeading && trim((string) $req) !== '0',
                'sort_order' => (int) $criterion->questions()->max('sort_order') + 1,
            ]);
            $added++;
        }
        ActivityLog::record('template.import', "Mengimpor {$added} pertanyaan ke {$criterion->name} {$template->versionLabel()}", $template);
        return back()->with('ok', "{$added} pertanyaan diimpor.");
    }

    private function questionData(Request $request): array
    {
        $data = $request->validate([
            'number' => 'required|string|max:20', 'text' => 'required|string|max:3000',
            'panel_id' => 'nullable|exists:panels,id', 'level' => 'nullable|integer|min:0|max:3',
        ]);
        $data['is_heading'] = $request->boolean('is_heading');
        $data['is_required'] = ! $data['is_heading'] && $request->boolean('is_required');
        $data['level'] = (int) ($data['level'] ?? 0);
        $data['panel_id'] = $data['is_heading'] ? null : ($data['panel_id'] ?? null);
        return $data;
    }

    public function storeQuestion(Request $request, Template $template, Criterion $criterion)
    {
        $this->ensureDraft($template);
        abort_unless($criterion->template_id === $template->id, 404);
        $data = $this->questionData($request) + ['template_id' => $template->id,
            'sort_order' => (int) $criterion->questions()->max('sort_order') + 1];
        $q = $criterion->questions()->create($data);
        ActivityLog::record('question.created', "Menambah pertanyaan {$q->number} pada {$criterion->name} {$template->versionLabel()}", $template);
        return back()->with('ok', 'Pertanyaan ditambahkan.');
    }

    public function updateQuestion(Request $request, Question $question)
    {
        $this->ensureDraft($question->template);
        $question->update($this->questionData($request));
        ActivityLog::record('question.updated', "Mengubah pertanyaan {$question->number} pada {$question->template->versionLabel()}", $question->template);
        return back()->with('ok', 'Pertanyaan diperbarui.');
    }

    public function toggleQuestion(Question $question)
    {
        $this->ensureDraft($question->template);
        $question->update(['is_active' => ! $question->is_active]);
        return back()->with('ok', $question->is_active ? 'Pertanyaan diaktifkan.' : 'Pertanyaan dinonaktifkan.');
    }

    public function moveQuestion(Question $question, string $dir)
    {
        $this->ensureDraft($question->template);
        $siblings = Question::where('criterion_id', $question->criterion_id)->orderBy('sort_order')->get()->values();
        $i = $siblings->search(fn ($q) => $q->id === $question->id);
        $j = $dir === 'up' ? $i - 1 : $i + 1;
        if ($j >= 0 && $j < $siblings->count()) {
            $other = $siblings[$j];
            $siblings[$i] = $other; $siblings[$j] = $question;
            foreach ($siblings as $k => $q) { $q->update(['sort_order' => $k + 1]); }
        }
        return back();
    }
}
