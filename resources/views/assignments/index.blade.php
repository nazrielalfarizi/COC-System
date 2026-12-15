@extends('layouts.app')
@section('title', 'Penugasan Panel')
@section('content')
<x-page-header title="Penugasan Panel" description="Pilih dokumen yang masih dalam tahap pengisian untuk menetapkan personel. Staff melihat dokumen yang ia buat atau ia terlibat di dalamnya." />

<section class="card overflow-hidden" aria-label="Dokumen dalam tahap pengisian">
    <form class="toolbar" method="get" role="search">
        <div class="input-icon min-w-64 flex-1">
            <x-icon name="search" />
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari booking number, judul, serial number…" aria-label="Cari dokumen">
        </div>
        <button class="btn"><x-icon name="search" /> Cari</button>
        @if (filled(request('q')))
            <a class="btn btn-ghost" href="{{ route('assignments.index') }}"><x-icon name="filter-x" /> Reset</a>
        @endif
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Dokumen</th><th>Panel ditugaskan</th><th>Verified / Approved</th><th>Status Proses</th><th class="text-right"><span class="sr-only">Aksi</span></th></tr>
            </thead>
            <tbody>
                @forelse ($docs as $d)
                    @php
                        $assigned = $d->assignedPanelCount();
                        $totalPanels = $d->totalPanelCount();
                    @endphp
                    <tr>
                        <td class="min-w-64">
                            <div class="flex items-center gap-2">
                                <span class="doc-number">{{ $d->booking_number }}</span>
                                <x-form-type :doc="$d" />
                            </div>
                            <p class="mt-0.5 line-clamp-1 text-muted" title="{{ $d->title }}">{{ $d->title }}</p>
                        </td>
                        <td class="whitespace-nowrap">
                            <div class="flex items-center gap-3">
                                <div class="meter w-20" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $totalPanels }}" aria-valuenow="{{ $assigned }}" aria-label="Panel ditugaskan">
                                    <span style="width: {{ $totalPanels ? round($assigned / $totalPanels * 100) : 0 }}%"></span>
                                </div>
                                <span class="tabular-nums"><span class="font-semibold text-fg">{{ $assigned }}</span><span class="text-muted">/{{ $totalPanels }}</span></span>
                            </div>
                        </td>
                        <td class="whitespace-nowrap tabular-nums">
                            {{ $d->personnel->where('kind', 'verified')->count() }} <span class="text-subtle">/</span> {{ $d->personnel->where('kind', 'approved')->count() }}
                        </td>
                        <td><x-status-badge :status="$d->process_status" /></td>
                        <td class="text-right"><a class="btn btn-primary btn-sm" href="{{ route('assignments.edit', $d) }}"><x-icon name="users" /> Atur</a></td>
                    </tr>
                @empty
                    <tr class="is-empty"><td colspan="5"><x-empty-state icon="users" title="Tidak ada dokumen dalam tahap pengisian" /></td></tr>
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
