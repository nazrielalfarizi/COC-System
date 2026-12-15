@extends('layouts.app')
@section('title', 'Penugasan Panel')
@section('content')
@php
    $max = config('coc.max_per_panel');
    $assigned = $doc->panelAssignments->groupBy('panel_id');
    $done = $panels->filter(fn ($p) => $assigned->has($p->id))->count();
    $nextCode = $doc->form_type === 'minor' ? 'I' : 'G';
    $allAssigned = $panels->every(fn ($p) => $assigned->has($p->id));
    $complete = $allAssigned && $signoff['verified']->isNotEmpty() && $signoff['approved']->isNotEmpty();
    $signoffNames = [
        'prepared' => $doc->creator->name,
        'verified' => $signoff['verified']->pluck('name')->implode(', '),
        'approved' => $signoff['approved']->pluck('name')->implode(', '),
    ];
@endphp

<x-page-header title="Penugasan Panel" description="Tetapkan CVE/AWO untuk setiap Questioner Panel. Prepared By, Verified By, dan Approved By terisi otomatis dari pilihan tersebut.">
    <x-slot:breadcrumbs>
        <a href="{{ auth()->user()->isAdmin() ? route('documents.index') : route('tasks.index') }}">{{ auth()->user()->isAdmin() ? 'Dokumen CoC' : 'Tugas Saya' }}</a>
        <x-icon name="chevron-right" />
        <a href="{{ route('documents.show', $doc) }}" class="font-mono">{{ $doc->booking_number }}</a>
        <x-icon name="chevron-right" />
        <span>Penugasan</span>
    </x-slot:breadcrumbs>
</x-page-header>

<section class="card mb-5" aria-labelledby="doc-info-title">
    <div class="card-header">
        <div class="flex items-center gap-3">
            <span class="tone-chip tone-blue"><x-icon name="file-text" /></span>
            <div>
                <h2 id="doc-info-title" class="card-title">Informasi Dokumen</h2>
                <p class="card-description">Referensi dokumen yang sedang ditugaskan</p>
            </div>
        </div>
        <x-status-badge :status="$doc->process_status" />
    </div>
    <dl class="meta-grid">
        <div><dt>Booking Number</dt><dd class="font-mono">{{ $doc->booking_number }}</dd></div>
        <div><dt>Jenis Dokumen</dt><dd>{{ $doc->formName() }}</dd></div>
        <div class="col-span-2"><dt>Judul Dokumen</dt><dd>{{ $doc->title ?: '–' }}</dd></div>
        <div><dt>Produk</dt><dd>{{ $doc->product_type }}</dd></div>
        <div><dt>Serial Number</dt><dd class="font-mono">{{ $doc->serial_number }}</dd></div>
        <div><dt>Tanggal Pembuatan</dt><dd>{{ $doc->created_date->translatedFormat('d M Y') }}</dd></div>
        <div><dt>Revisi</dt><dd class="font-mono">{{ str_pad($doc->revision, 2, '0', STR_PAD_LEFT) }}</dd></div>
        @if ($doc->parent)
            <div><dt>Form 248 asal</dt><dd class="font-mono">{{ $doc->parent->booking_number }}</dd></div>
        @endif
    </dl>
</section>

<form method="post" action="{{ route('assignments.update', $doc) }}" id="assignForm" data-unsaved-guard>
    @csrf
    @method('PUT')

    <div class="flex flex-col gap-4 lg:gap-5">
        <section class="card overflow-hidden" aria-labelledby="panels-title">
            <div class="card-header">
                <div>
                    <h2 id="panels-title" class="card-title">Penugasan Questioner Panel</h2>
                    <p class="card-description max-w-3xl">Setiap pertanyaan form ditautkan ke satu panel (0–8). CVE/AWO yang ditugaskan pada sebuah panel mengisi semua pertanyaan panel tersebut; CVE yang dipilih menjadi Verified By dan AWO menjadi Approved By.</p>
                </div>
                <div class="w-36 shrink-0 text-right" data-counter="panels" data-total="{{ $panels->count() }}">
                    <p class="text-xl font-semibold tracking-tight text-fg tabular-nums"><span data-counter-value>{{ $done }}</span><span class="text-sm font-medium text-muted">/{{ $panels->count() }}</span></p>
                    <div class="meter mt-1.5" aria-hidden="true"><span data-counter-bar style="width: {{ $panels->count() ? round($done / $panels->count() * 100) : 0 }}%"></span></div>
                    <p class="mt-1 text-xs text-muted">panel ditugaskan</p>
                </div>
            </div>
            @if ($doc->form_type === 'minor' && ! $doc->change_kind)
                <div class="alert alert-warning mx-5 mt-4 mb-0">
                    <x-icon name="triangle-alert" />
                    <p>Bagian E (Repair/Alteration) belum dipilih, jadi panel dari bagian F dan G sama-sama ditampilkan.</p>
                </div>
            @endif
            <div class="table-wrap {{ $doc->form_type === 'minor' && ! $doc->change_kind ? 'mt-4 border-t border-line' : '' }}">
                <table class="table">
                    <thead>
                        <tr><th class="w-[34%]">Panel &amp; Cakupan Pertanyaan</th><th>User yang Ditugaskan</th><th class="w-44">Status Penugasan</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($panels as $p)
                            @php
                                $current = ($assigned[$p->id] ?? collect())->pluck('user_id')->all();
                                $slots = max(1, count($current));
                            @endphp
                            <tr data-crit="{{ $p->id }}" data-section="panels" data-panel="{{ $p->number }}" data-label="{{ $p->label() }}" class="[&>td]:align-top">
                                <td>
                                    <div class="flex items-start gap-3">
                                        <span class="crit-num inline-grid">{{ $p->number }}</span>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-fg">{{ $p->label() }}</p>
                                            <p class="mt-0.5 text-xs text-muted">{{ $p->question_count }} pertanyaan</p>
                                            @if (count($p->coverage))
                                                <button type="button" class="link mt-1 inline-flex items-center gap-1 text-xs" popovertarget="coverage-{{ $p->id }}" style="anchor-name: --coverage-{{ $p->id }}">
                                                    Lihat cakupan <x-icon name="chevron-down" class="size-3.5" />
                                                </button>
                                                <div id="coverage-{{ $p->id }}" popover class="menu max-h-80 w-96 overflow-y-auto" data-placement="bottom-start" style="position-anchor: --coverage-{{ $p->id }}">
                                                    <p class="menu-label">Cakupan {{ $p->label() }}</p>
                                                    <ul class="flex flex-col px-2.5 pb-1.5 text-[13px] leading-snug text-fg-2">
                                                        @foreach ($p->coverage as $cv)
                                                            <li class="border-b border-line py-1.5 last:border-b-0">{{ $cv }}</li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="slots flex max-w-xl flex-col gap-2">
                                        @for ($k = 0; $k < $slots; $k++)
                                            <div class="slot flex items-center gap-2">
                                                <select name="panels[{{ $p->id }}][]" class="crit-select min-w-0 flex-1" aria-label="Pengguna {{ $k + 1 }} untuk {{ $p->label() }}">
                                                    <option value="">Pilih User {{ $k + 1 }}…</option>
                                                    @foreach ($p->eligible as $eu)
                                                        @php($affiliation = $p->affiliationOf($eu))
                                                        <option value="{{ $eu->id }}" data-aff="{{ $affiliation }}" data-name="{{ $eu->name }}" @selected(($current[$k] ?? null) == $eu->id)>{{ $eu->name }} · {{ strtoupper($affiliation) }}</option>
                                                    @endforeach
                                                </select>
                                                <button type="button" @class(['slot-rm btn btn-ghost btn-icon text-subtle hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/10 dark:hover:text-red-400', 'invisible' => $slots < 2]) aria-label="Hapus pengguna {{ $k + 1 }} dari {{ $p->label() }}" data-tooltip="Hapus"><x-icon name="x" /></button>
                                            </div>
                                        @endfor
                                    </div>
                                    @if ($max > 1)
                                        <button type="button" class="add-slot link mt-2 inline-flex items-center gap-1 text-[13px]" data-max="{{ $max }}"><x-icon name="plus" class="size-4" /> Tambah Pengguna</button>
                                    @endif
                                </td>
                                <td class="st pt-4!">
                                    @if (count($current))
                                        <span class="badge badge-dot badge-green">Ditugaskan</span>
                                    @else
                                        <span class="badge badge-dot badge-gray">Belum Ditugaskan</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr class="is-empty"><td colspan="3"><x-empty-state icon="layers" title="Tidak ada pertanyaan berpanel pada form ini" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card" aria-labelledby="signoff-title">
            <div class="card-header">
                <div>
                    <h2 id="signoff-title" class="card-title">{{ $nextCode }}. Approval</h2>
                    <p class="card-description">Terisi otomatis dari penugasan panel di atas, tidak perlu dipilih lagi. Daftar ini diperbarui setiap kali pilihan panel berubah dan disimpan bersama penugasan.</p>
                </div>
            </div>
            <div class="grid gap-4 p-5 lg:grid-cols-3">
                @foreach ([
                    'prepared' => ['Pembuat dokumen, tercatat otomatis.', ''],
                    'verified' => ['CVE yang dipilih pada panel; memverifikasi lebih dulu saat Approval Request.', 'Belum ada CVE yang dipilih pada panel.'],
                    'approved' => ['AWO yang dipilih pada panel; menyetujui setelah semua Verified By memverifikasi.', 'Belum ada AWO yang dipilih pada panel.'],
                ] as $kind => [$desc, $emptyText])
                    @php($people = $kind === 'prepared' ? collect([['name' => $doc->creator->name, 'panels' => []]]) : $signoff[$kind])
                    <div class="signoff" data-kind="{{ $kind }}">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold text-fg">{{ \App\Models\PersonnelAssignment::KINDS[$kind] }}</p>
                                <p class="mt-0.5 text-xs text-muted">{{ $desc }}</p>
                            </div>
                            <span class="badge cnt {{ $people->count() ? 'badge-blue' : 'badge-gray' }} shrink-0">{{ $people->count() }} personel</span>
                        </div>
                        <div class="people flex flex-col gap-1.5" @if ($kind !== 'prepared') aria-live="polite" @endif>
                            @foreach ($people as $person)
                                <div class="person">
                                    <span class="flex min-w-0 items-center gap-2"><span class="avatar size-6 text-[10px]">{{ strtoupper(mb_substr($person['name'], 0, 1)) }}</span><span class="truncate">{{ $person['name'] }}</span></span>
                                    @if ($kind === 'prepared')
                                        <span class="inline-flex shrink-0 items-center gap-1 text-xs font-medium text-muted"><x-icon name="shield-check" size="13" /> Pembuat dokumen</span>
                                    @else
                                        <span class="shrink-0 text-xs text-muted">Panel {{ implode(', ', $person['panels']) }}</span>
                                    @endif
                                </div>
                            @endforeach
                            @if ($kind !== 'prepared')
                                <p class="person-empty" @if ($people->count()) hidden @endif>{{ $emptyText }}</p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="card" aria-labelledby="summary-title">
            <div class="card-header">
                <div>
                    <h2 id="summary-title" class="card-title">Ringkasan Penugasan</h2>
                    <p class="card-description">Periksa seluruh personel sebelum penugasan disimpan.</p>
                </div>
                <span class="badge badge-dot {{ $complete ? 'badge-green' : 'badge-amber' }}" data-summary="status">{{ $complete ? 'Lengkap' : 'Belum Lengkap' }}</span>
            </div>
            <dl class="grid gap-x-6 gap-y-4 border-b border-line p-5 sm:grid-cols-2 lg:grid-cols-3 [&_dd]:mt-1 [&_dd]:text-[13.5px] [&_dd]:font-medium [&_dd]:text-fg [&_dt]:text-xs [&_dt]:font-medium [&_dt]:text-muted">
                <div><dt>Booking Number</dt><dd class="font-mono">{{ $doc->booking_number }}</dd></div>
                <div><dt>Serial Number</dt><dd class="font-mono">{{ $doc->serial_number }}</dd></div>
                <div><dt>Tanggal Pembuatan</dt><dd>{{ $doc->created_date->translatedFormat('d M Y') }}</dd></div>
                <div><dt>Questioner Panel</dt><dd data-summary="panels-done">{{ $done ? $done.' dari '.$panels->count().' panel ditugaskan' : 'Belum ditugaskan' }}</dd></div>
                <div><dt>Panel belum ditugaskan</dt><dd data-summary="panels-missing">{{ $panels->reject(fn ($p) => $assigned->has($p->id))->map->label()->implode(', ') ?: '–' }}</dd></div>
                @if ($doc->approval_target)
                    <div><dt>{{ $doc->form_type === 'major' ? 'E. ' : '' }}Target Approval</dt><dd>{{ $doc->approval_target }}</dd></div>
                @endif
            </dl>
            <dl class="grid gap-x-6 gap-y-4 p-5 sm:grid-cols-3">
                @foreach (\App\Models\PersonnelAssignment::KINDS as $k => $l)
                    <div>
                        <dt class="text-xs font-medium text-muted">{{ $l }}</dt>
                        <dd class="mt-1 text-[13px] font-medium text-fg" data-summary="{{ $k }}">{{ $signoffNames[$k] ?: 'Belum ditentukan' }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    </div>

    <div class="action-bar">
        <x-back-to-documents class="btn-ghost" />
        <div class="flex flex-wrap items-center gap-2">
            <a class="btn btn-ghost" href="{{ route('documents.show', $doc) }}">Batal</a>
            <button class="btn btn-primary"><x-icon name="check" /> Simpan Penugasan</button>
        </div>
    </div>
</form>

<template id="person-template">
    <div class="person">
        <span class="flex min-w-0 items-center gap-2"><span class="avatar size-6 text-[10px]" data-person-initial></span><span class="truncate" data-person-name></span></span>
        <span class="shrink-0 text-xs text-muted" data-person-source></span>
    </div>
</template>
@endsection
