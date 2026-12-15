@extends('layouts.app')
@section('title', 'Monitoring Dokumen')
@section('content')
@php
    $filtered = filled(request('q')) || filled(request('form')) || filled(request('status'));
@endphp

<x-page-header title="Monitoring Dokumen" description="Progres pengisian dan penugasan panel tiap dokumen. Usia dokumen menunjukkan lama dokumen berjalan, bukan deadline." />

<section class="card overflow-hidden" aria-label="Monitoring dokumen">
    <form class="toolbar" method="get" role="search">
        <div class="input-icon min-w-64 flex-1">
            <x-icon name="search" />
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari booking number, judul, serial number…" aria-label="Cari dokumen">
        </div>
        <select name="form" data-autosubmit aria-label="Filter jenis form">
            <option value="">Semua form</option>
            <option value="major" @selected(request('form') == 'major')>Form 248 (Template A)</option>
            <option value="minor" @selected(request('form') == 'minor')>Form 241 (Template B)</option>
        </select>
        <select name="status" data-autosubmit aria-label="Filter status proses">
            <option value="">Semua status proses</option>
            @foreach (\App\Support\Status::LABELS as $key => $label)
                <option value="{{ $key }}" @selected(request('status') == $key)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn">Terapkan</button>
        @if ($filtered)
            <a class="btn btn-ghost" href="{{ route('monitoring.index') }}"><x-icon name="filter-x" /> Reset</a>
        @endif
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Dokumen</th><th>Panel ditugaskan</th><th>Progres pengisian</th><th>Tgl Pembuatan</th>
                    <th>Usia</th><th>Status Proses</th><th>Status Akhir</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($docs as $d)
                    @php
                        $assigned = $d->assignedPanelCount();
                        $totalPanels = $d->totalPanelCount();
                        $groups = $d->panelAssignments->sortBy('panel.number')->groupBy('panel_id');
                    @endphp
                    <tr>
                        <td class="min-w-60">
                            <div class="flex items-center gap-2">
                                <a class="doc-number" href="{{ route('documents.show', $d) }}">{{ $d->booking_number }}</a>
                                <x-form-type :doc="$d" />
                            </div>
                            <p class="mt-0.5 line-clamp-1 text-muted" title="{{ $d->title }}">{{ $d->title }}</p>
                            @if ($d->parent)
                                <p class="mt-0.5 text-xs text-muted">dari Form 248 <span class="font-mono">{{ $d->parent->booking_number }}</span></p>
                            @endif
                        </td>
                        <td class="whitespace-nowrap">
                            <button type="button" popovertarget="panels-{{ $d->id }}" style="anchor-name: --panels-{{ $d->id }}"
                                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-md px-1.5 py-1 -mx-1.5 transition-colors hover:bg-surface-3"
                                    aria-label="Detail panel {{ $d->booking_number }}: {{ $assigned }} dari {{ $totalPanels }} panel ditugaskan">
                                <span class="tabular-nums"><span class="font-semibold text-fg">{{ $assigned }}</span><span class="text-muted">/{{ $totalPanels }}</span></span>
                                <span class="text-xs text-muted">panel</span>
                                <x-icon name="chevron-down" class="size-3.5 text-subtle" />
                            </button>
                            <div id="panels-{{ $d->id }}" popover class="menu w-80" data-placement="bottom-start" style="position-anchor: --panels-{{ $d->id }}">
                                <p class="menu-label">Penugasan panel · {{ $d->booking_number }}</p>
                                @forelse ($groups as $assignments)
                                    <div class="flex items-start gap-3 rounded-lg px-2.5 py-2">
                                        <span class="badge badge-blue shrink-0">{{ $assignments->first()->panel->label() }}</span>
                                        <span class="min-w-0 text-[13px] leading-snug text-fg-2">{{ $assignments->pluck('user.name')->implode(', ') }}</span>
                                    </div>
                                @empty
                                    <p class="px-2.5 py-2 text-[13px] text-muted">Belum ada panel yang ditugaskan.</p>
                                @endforelse
                            </div>
                        </td>
                        <td><x-progress :p="$d->progress()" class="w-40" /></td>
                        <td class="whitespace-nowrap">{{ $d->created_date->translatedFormat('d M Y') }}</td>
                        <td class="whitespace-nowrap tabular-nums">{{ $d->ageInDays() }} hari</td>
                        <td><x-status-badge :status="$d->process_status" /></td>
                        <td><x-final-badge :value="$d->final_status" /></td>
                    </tr>
                @empty
                    <tr class="is-empty"><td colspan="7"><x-empty-state icon="activity" title="Tidak ada dokumen" text="{{ $filtered ? 'Coba ubah kata kunci atau filter.' : 'Dokumen yang sedang berjalan akan tampil di sini.' }}" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($docs->hasPages())
        <div class="card-footer">
            <span class="text-xs text-muted">Menampilkan {{ $docs->count() }} dari {{ $docs->total() }} dokumen</span>
            {{ $docs->links('partials.pagination') }}
        </div>
    @endif
</section>
@endsection
