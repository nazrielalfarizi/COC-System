@extends('layouts.app')
@section('title', 'Dokumen CoC')
@section('content')
@php($filtered = filled(request('q')) || filled(request('status')) || filled(request('form')) || filled(request('final')) || filled(request('sort')))

<x-page-header title="Dokumen CoC" description="Seluruh dokumen Classification of Changes beserta status prosesnya.">
    <x-slot:actions>
        @if (auth()->user()->canAuthor())
            <a class="btn btn-primary" href="{{ route('documents.create') }}"><x-icon name="plus" /> Buat Dokumen CoC</a>
        @endif
    </x-slot:actions>
</x-page-header>

<div class="flex flex-col gap-4 lg:gap-5">
    <div class="grid gap-4 sm:grid-cols-3 lg:gap-5">
        <x-stat-card label="Total Dokumen" :value="$stats['total']" icon="file-text" :href="route('documents.index')" caption="Seluruh dokumen aktif" />
        <x-stat-card label="Belum Ditugaskan" :value="$stats['unassigned']" icon="user-x" :href="route('documents.index', ['status' => 'belum_ditugaskan'])" caption="Perlu penugasan Staff/Admin" />
        <x-stat-card label="Sudah Diberikan Penugasan" :value="$stats['assigned']" icon="users" :href="route('monitoring.index')" caption="Sedang berjalan" />
    </div>

    <section class="card overflow-hidden" aria-label="Daftar dokumen">
        <form class="toolbar" method="get" role="search">
            <div class="input-icon min-w-64 flex-1">
                <x-icon name="search" />
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari booking number atau judul dokumen…" aria-label="Cari dokumen">
            </div>
            <select name="status" data-autosubmit aria-label="Filter status">
                <option value="">Semua status</option>
                @foreach (\App\Support\Status::LABELS as $key => $label)
                    <option value="{{ $key }}" @selected(request('status') == $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="form" data-autosubmit aria-label="Filter jenis form">
                <option value="">Semua jenis</option>
                <option value="major" @selected(request('form') == 'major')>Form 248 (Template A)</option>
                <option value="minor" @selected(request('form') == 'minor')>Form 241 (Template B)</option>
            </select>
            <select name="sort" data-autosubmit aria-label="Urutkan">
                <option value="">Terbaru dibuat</option>
                <option value="oldest" @selected(request('sort') == 'oldest')>Terlama dibuat</option>
            </select>
            @if (filled(request('final')))
                <input type="hidden" name="final" value="{{ request('final') }}">
            @endif
            @if ($filtered)
                <a class="btn btn-ghost" href="{{ route('documents.index') }}"><x-icon name="filter-x" /> Reset</a>
            @endif
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Dokumen</th><th>Produk / Serial Number</th><th class="text-center">Rev.</th>
                        <th>Tanggal Pembuatan</th><th>Status</th><th class="text-right"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($docs as $d)
                        <tr>
                            <td class="w-full max-w-0 min-w-72">
                                <div class="flex items-center gap-2">
                                    <a class="doc-number" href="{{ route('documents.show', $d) }}">{{ $d->booking_number }}</a>
                                    <x-form-type :doc="$d" />
                                </div>
                                <p class="mt-0.5 truncate text-fg-2" title="{{ $d->title }}">{{ $d->title }}</p>
                                @if ($d->parent)
                                    <p class="mt-0.5 text-xs text-muted">dari Form 248 <span class="font-mono">{{ $d->parent->booking_number }}</span></p>
                                @elseif ($d->minorForm)
                                    <p class="mt-0.5 text-xs text-muted">lanjut ke Form 241 <span class="font-mono">{{ $d->minorForm->booking_number }}</span></p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                <span class="text-fg-2">{{ $d->product_type }}</span>
                                <p class="mt-0.5 font-mono text-xs text-muted">{{ $d->serial_number }}</p>
                            </td>
                            <td class="text-center font-mono text-[12.5px]">{{ str_pad($d->revision, 2, '0', STR_PAD_LEFT) }}</td>
                            <td class="whitespace-nowrap">{{ $d->created_date->translatedFormat('d M Y') }}</td>
                            <td><x-status-badge :status="$d->process_status" /></td>
                            <td class="text-right">
                                <button type="button" class="btn btn-ghost btn-sm btn-icon" popovertarget="doc-menu-{{ $d->id }}" style="anchor-name: --doc-{{ $d->id }}" aria-label="Aksi untuk {{ $d->booking_number }}">
                                    <x-icon name="ellipsis" />
                                </button>
                                <div id="doc-menu-{{ $d->id }}" popover class="menu text-left" style="position-anchor: --doc-{{ $d->id }}">
                                    <p class="menu-label font-mono normal-case">{{ $d->booking_number }}</p>
                                    <a class="menu-item" href="{{ route('documents.show', $d) }}"><x-icon name="file-text" /> Detail dokumen</a>
                                    @if (auth()->user()->canAssignPersonnel() && $d->isEditable())
                                        <a class="menu-item" href="{{ route('assignments.edit', $d) }}"><x-icon name="users" /> Penugasan</a>
                                    @endif
                                    <a class="menu-item" href="{{ route('documents.fill', $d) }}">
                                        @if ($d->isEditable())
                                            <x-icon name="square-pen" /> Isi Form
                                        @else
                                            <x-icon name="eye" /> Lihat Jawaban
                                        @endif
                                    </a>
                                    <div class="menu-sep"></div>
                                    <a class="menu-item" href="{{ route('documents.pdf', $d) }}" target="_blank" rel="noopener" data-no-prefetch><x-icon name="file-down" /> Unduh PDF</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr class="is-empty">
                            <td colspan="6">
                                @if ($filtered)
                                    <x-empty-state icon="search" title="Tidak ada dokumen yang cocok" text="Coba ubah kata kunci atau filter pencarian.">
                                        <a class="btn" href="{{ route('documents.index') }}"><x-icon name="filter-x" /> Reset filter</a>
                                    </x-empty-state>
                                @else
                                    <x-empty-state icon="file-text" title="Belum ada dokumen" text="Dokumen CoC yang dibuat akan tampil di sini." />
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="card-footer">
            <span class="text-xs text-muted">Menampilkan {{ $docs->count() }} dari {{ $docs->total() }} dokumen</span>
            {{ $docs->links('partials.pagination') }}
        </div>
    </section>
</div>
@endsection
