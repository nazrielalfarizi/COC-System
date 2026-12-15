@extends('layouts.app')
@section('title', $template->versionLabel())
@section('content')
@php
    $draft = $template->status === 'draft';
    $statusBadge = ['active' => 'badge-green', 'draft' => 'badge-amber', 'retired' => 'badge-gray'];
    $statusLabel = ['active' => 'Aktif', 'draft' => 'Draft', 'retired' => 'Tidak aktif'];
@endphp

<x-page-header :title="$template->typeLabel().' · v'.$template->version">
    <x-slot:breadcrumbs>
        <a href="{{ route('templates.index') }}">Manajemen Form</a>
        <x-icon name="chevron-right" />
        <span>{{ $template->versionLabel() }}</span>
    </x-slot:breadcrumbs>
    <div class="mt-2 flex flex-wrap items-center gap-2 text-[13px] text-muted">
        <span class="badge badge-dot {{ $statusBadge[$template->status] }}">{{ $statusLabel[$template->status] }}</span>
        <span class="font-mono text-xs">{{ $template->form_code }}</span>
        @if ($template->published_at)
            <span aria-hidden="true">·</span>
            <span>dipublikasikan {{ $template->published_at->timezone(config('coc.timezone'))->translatedFormat('d M Y') }}</span>
        @endif
    </div>
    <x-slot:actions>
        <a class="btn" href="{{ route('templates.preview', $template) }}"><x-icon name="eye" /> Pratinjau</a>
        @if ($draft)
            <form method="post" action="{{ route('templates.publish', $template) }}">
                @csrf
                <button class="btn btn-primary" data-confirm="Publikasikan versi ini? Versi aktif sebelumnya akan dinonaktifkan untuk dokumen baru." data-confirm-ok="Publikasikan"><x-icon name="upload" /> Publikasikan</button>
            </form>
        @else
            <form method="post" action="{{ route('templates.new-version', $template) }}">
                @csrf
                <button class="btn btn-primary"><x-icon name="plus" /> Buat Versi Baru</button>
            </form>
        @endif
    </x-slot:actions>
</x-page-header>

@if ($draft)
    <div class="alert alert-warning">
        <x-icon name="square-pen" />
        <p>Versi ini masih <b>draft</b>. Perubahan pertanyaan belum dipakai dokumen baru sampai versi ini dipublikasikan.</p>
    </div>
@endif

<div class="grid items-start gap-4 lg:gap-5 xl:grid-cols-[17.5rem_minmax(0,1fr)]">
    {{-- Navigasi kriteria --}}
    <nav class="card p-2 xl:sticky xl:top-20 xl:max-h-[calc(100dvh-6.5rem)] xl:overflow-y-auto" aria-label="Kriteria" style="scrollbar-width: thin">
        @foreach ($template->sections as $sec)
            <p class="px-2.5 pt-3 pb-1.5 text-[11px] font-semibold tracking-wide text-subtle uppercase first:pt-1.5">{{ $sec->label() }}</p>
            @forelse ($sec->criteria as $c)
                @php($active = $current && $current->id === $c->id)
                <a href="?kriteria={{ $c->id }}" @if ($active) aria-current="true" @endif
                   @class(['flex items-start justify-between gap-2 rounded-lg px-2.5 py-2 text-[13px] leading-snug transition-colors', 'bg-primary-soft font-medium text-primary-ink' => $active, 'text-fg-2 hover:bg-surface-2 hover:text-fg' => ! $active])>
                    <span class="min-w-0">
                        {{ $c->label() }}
                        @if ($c->group_label)
                            <span class="block text-xs font-normal text-muted">{{ ucfirst(strtolower($c->group_label)) }}</span>
                        @endif
                    </span>
                    <span class="mt-px shrink-0 text-xs text-muted tabular-nums">{{ $counts[$c->id] ?? 0 }}</span>
                </a>
            @empty
                <p class="px-2.5 py-1 text-xs text-muted">Tidak ada kriteria (diisi dari data dokumen)</p>
            @endforelse
        @endforeach
    </nav>

    <div class="flex min-w-0 flex-col gap-4 lg:gap-5">
        <section class="card overflow-hidden" aria-labelledby="crit-title">
            <div class="card-header">
                <div>
                    <p class="text-xs font-medium text-muted">{{ $current?->section->label() }}</p>
                    <h2 id="crit-title" class="card-title mt-0.5">{{ $current?->label() }}</h2>
                    <p class="card-description max-w-3xl">{{ $current?->description ?: 'Setiap pertanyaan ditautkan ke satu Questioner Panel (0–8). Baris "Judul" adalah butir induk tanpa jawaban.' }}</p>
                </div>
                <span class="badge badge-outline shrink-0 tabular-nums">{{ $questions->count() }} pertanyaan</span>
            </div>

            @if ($draft)
                <div class="divide-y divide-line">
                    @forelse ($questions as $q)
                        <div @class(['px-5 py-3.5', 'bg-surface-2/60' => ! $q->is_active])>
                            <form id="qf-{{ $q->id }}" method="post" action="{{ route('questions.update', $q) }}" class="hidden">
                                @csrf
                                @method('PUT')
                            </form>
                            <div @class(['flex items-start gap-3', 'pl-6' => $q->level, 'opacity-60' => ! $q->is_active])>
                                <input form="qf-{{ $q->id }}" type="text" name="number" value="{{ $q->number }}" aria-label="Nomor" class="w-16 shrink-0 text-center font-mono">
                                <textarea form="qf-{{ $q->id }}" name="text" rows="1" aria-label="Teks pertanyaan {{ $q->number }}" @class(['min-h-9 flex-1', 'font-semibold' => $q->is_heading])>{{ $q->text }}</textarea>
                            </div>
                            <div @class(['mt-2.5 flex flex-wrap items-center gap-x-5 gap-y-2', 'pl-[5.5rem]' => $q->level, 'pl-[4.75rem]' => ! $q->level])>
                                <select form="qf-{{ $q->id }}" name="panel_id" aria-label="Panel {{ $q->number }}" class="h-8 w-32 py-1 text-[13px]">
                                    <option value="">–</option>
                                    @foreach ($panels as $pn)
                                        <option value="{{ $pn->id }}" @selected($q->panel_id === $pn->id)>Panel {{ $pn->number }}</option>
                                    @endforeach
                                </select>
                                <label class="check text-xs"><input form="qf-{{ $q->id }}" type="checkbox" name="is_heading" value="1" @checked($q->is_heading)> Judul</label>
                                <label class="check text-xs"><input form="qf-{{ $q->id }}" type="checkbox" name="is_required" value="1" @checked($q->is_required)> Wajib</label>
                                <label class="check text-xs"><input form="qf-{{ $q->id }}" type="checkbox" name="level" value="1" @checked($q->level > 0)> Sub-butir</label>
                                @unless ($q->is_active)
                                    <span class="badge badge-dot badge-gray">Nonaktif</span>
                                @endunless
                                <div class="ms-auto flex items-center gap-1">
                                    <button form="qf-{{ $q->id }}" class="btn btn-soft btn-sm"><x-icon name="save" /> Simpan</button>
                                    <form method="post" action="{{ route('questions.move', [$q, 'up']) }}">
                                        @csrf
                                        <button class="btn btn-ghost btn-sm btn-icon" aria-label="Naikkan {{ $q->number }}" data-tooltip="Naik"><x-icon name="arrow-up" /></button>
                                    </form>
                                    <form method="post" action="{{ route('questions.move', [$q, 'down']) }}">
                                        @csrf
                                        <button class="btn btn-ghost btn-sm btn-icon" aria-label="Turunkan {{ $q->number }}" data-tooltip="Turun"><x-icon name="arrow-down" /></button>
                                    </form>
                                    <form method="post" action="{{ route('questions.toggle', $q) }}">
                                        @csrf
                                        <button class="btn btn-ghost btn-sm btn-icon" aria-label="{{ $q->is_active ? 'Nonaktifkan' : 'Aktifkan' }} {{ $q->number }}" data-tooltip="{{ $q->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                            <x-icon :name="$q->is_active ? 'eye-off' : 'eye'" />
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <x-empty-state icon="list-checks" title="Belum ada pertanyaan pada kriteria ini" text="Tambahkan pertanyaan atau unggah dari CSV di bawah." />
                    @endforelse
                </div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr><th class="w-20">No.</th><th>Pertanyaan</th><th class="w-28">Panel</th><th class="w-36">Jenis</th><th class="w-28">Status</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($questions as $q)
                                <tr @class(['opacity-55' => ! $q->is_active])>
                                    <td @class(['font-mono text-[12.5px] whitespace-nowrap', 'pl-10!' => $q->level])>{{ $q->number }}</td>
                                    <td @class(['leading-relaxed', 'font-semibold text-fg' => $q->is_heading, 'text-fg' => ! $q->is_heading])>{{ $q->text }}</td>
                                    <td class="whitespace-nowrap">
                                        @if ($q->panel)
                                            <span class="chip">Panel {{ $q->panel->number }}</span>
                                        @else
                                            <span class="text-subtle">–</span>
                                        @endif
                                    </td>
                                    <td class="text-xs whitespace-nowrap">{{ $q->is_heading ? 'Judul butir' : ($q->is_required ? 'Wajib' : 'Opsional') }}{{ $q->level ? ' · sub' : '' }}</td>
                                    <td>
                                        @if ($q->is_active)
                                            <span class="badge badge-dot badge-green">Aktif</span>
                                        @else
                                            <span class="badge badge-dot badge-gray">Nonaktif</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr class="is-empty"><td colspan="5"><x-empty-state icon="list-checks" title="Belum ada pertanyaan pada kriteria ini" /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        @if ($draft && $current)
            <div class="grid items-start gap-4 lg:gap-5 2xl:grid-cols-2">
                <form class="card" method="post" action="{{ route('questions.store', [$template, $current]) }}">
                    @csrf
                    <div class="card-header">
                        <div>
                            <h2 class="card-title">Tambah pertanyaan</h2>
                            <p class="card-description">Ditambahkan ke {{ $current->label() }}</p>
                        </div>
                    </div>
                    <div class="card-body flex flex-col gap-4">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="label" for="new-number">Nomor</label>
                                <input type="text" id="new-number" name="number" required placeholder="mis. a, b.1, 10" class="font-mono">
                            </div>
                            <div>
                                <label class="label" for="new-panel">Questioner Panel</label>
                                <select id="new-panel" name="panel_id">
                                    <option value="">– (judul butir)</option>
                                    @foreach ($panels as $pn)
                                        <option value="{{ $pn->id }}">Panel {{ $pn->number }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="label" for="new-text">Teks pertanyaan</label>
                            <textarea id="new-text" name="text" required rows="3"></textarea>
                        </div>
                        <div class="flex flex-wrap gap-x-5 gap-y-2">
                            <label class="check"><input type="checkbox" name="is_required" value="1" checked> Wajib diisi</label>
                            <label class="check"><input type="checkbox" name="level" value="1"> Sub-butir (a.1, b.1)</label>
                            <label class="check"><input type="checkbox" name="is_heading" value="1"> Judul butir (tanpa jawaban)</label>
                        </div>
                    </div>
                    <div class="card-footer justify-end">
                        <button class="btn btn-primary"><x-icon name="plus" /> Tambah ke {{ $current->label() }}</button>
                    </div>
                </form>

                <form class="card" method="post" action="{{ route('templates.import', [$template, $current]) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="card-header">
                        <div>
                            <h2 class="card-title">Unggah pertanyaan (CSV)</h2>
                            <p class="card-description">Tambahkan banyak pertanyaan sekaligus ke kriteria terpilih</p>
                        </div>
                    </div>
                    <div class="card-body flex flex-col gap-4">
                        <div class="rounded-lg bg-surface-2 p-3.5 text-[13px] leading-relaxed text-fg-2 ring-1 ring-line ring-inset">
                            Kolom: <code class="rounded bg-surface-3 px-1 py-0.5 font-mono text-xs text-fg">nomor,pertanyaan,panel,wajib,tingkat,judul</code>.
                            Panel = 0–8, wajib = 1/0, tingkat = 0 (butir) / 1 (sub-butir), judul = 1 untuk butir induk tanpa jawaban.
                            Baris pertama boleh berupa header. Pertanyaan ditambahkan ke kriteria terpilih pada versi draft ini.
                        </div>
                        <div>
                            <label class="label" for="csv-file">Berkas CSV</label>
                            <input type="file" id="csv-file" name="file" accept=".csv,text/csv" required>
                        </div>
                    </div>
                    <div class="card-footer justify-end">
                        <button class="btn"><x-icon name="upload" /> Unggah</button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</div>
@endsection
