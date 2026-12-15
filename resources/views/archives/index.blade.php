@extends('layouts.app')
@section('title', 'Arsip Dokumen')
@section('content')
@php($filtered = filled(request('q')) || filled(request('final')))

<x-page-header title="Arsip Dokumen" description="Finished CoC Database: dokumen yang telah disetujui beserta PDF-nya." />

<section class="card overflow-hidden" aria-label="Arsip dokumen">
    <form class="toolbar" method="get" role="search">
        <div class="input-icon min-w-64 flex-1">
            <x-icon name="search" />
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari booking number, judul, serial number…" aria-label="Cari arsip">
        </div>
        <select name="final" data-autosubmit aria-label="Filter status akhir">
            <option value="">Semua status akhir</option>
            <option value="major" @selected(request('final') == 'major')>Major</option>
            <option value="minor" @selected(request('final') == 'minor')>Minor</option>
        </select>
        <button class="btn"><x-icon name="search" /> Cari</button>
        @if ($filtered)
            <a class="btn btn-ghost" href="{{ route('archives.index') }}"><x-icon name="filter-x" /> Reset</a>
        @endif
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Booking Number</th><th>Judul</th><th>Form</th><th>Produk</th><th>Serial Number</th>
                    <th class="text-center">Rev.</th><th>Status Akhir</th><th>Tgl Penyimpanan</th><th class="text-right">PDF</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $ar)
                    @php($d = $ar->document)
                    <tr>
                        <td class="whitespace-nowrap">
                            <a class="doc-number" href="{{ route('documents.show', $d) }}">{{ $d->booking_number }}</a>
                            @if ($d->parent)
                                <p class="mt-0.5 text-xs text-muted">dari Form 248 <span class="font-mono">{{ $d->parent->booking_number }}</span></p>
                            @endif
                            @if ($d->minorForm)
                                <p class="mt-0.5 text-xs text-muted">lanjut ke Form 241 <span class="font-mono">{{ $d->minorForm->booking_number }}</span></p>
                            @endif
                        </td>
                        <td class="min-w-56"><span class="line-clamp-2 text-fg" title="{{ $d->title }}">{{ $d->title }}</span></td>
                        <td><x-form-type :doc="$d" /></td>
                        <td class="whitespace-nowrap">{{ $d->product_type }}</td>
                        <td class="font-mono text-[12.5px] whitespace-nowrap">{{ $d->serial_number }}</td>
                        <td class="text-center font-mono text-[12.5px]">{{ str_pad($d->revision, 2, '0', STR_PAD_LEFT) }}</td>
                        <td><x-final-badge :value="$d->final_status" /></td>
                        <td class="whitespace-nowrap">{{ $ar->archived_at->timezone(config('coc.timezone'))->translatedFormat('d M Y') }}</td>
                        <td class="text-right">
                            <a class="btn btn-sm" href="{{ route('archives.download', $ar) }}" data-no-prefetch><x-icon name="download" /> v{{ $ar->file_version }}</a>
                        </td>
                    </tr>
                @empty
                    <tr class="is-empty"><td colspan="9"><x-empty-state icon="archive" title="{{ $filtered ? 'Tidak ada arsip yang cocok' : 'Belum ada dokumen di arsip' }}" text="{{ $filtered ? 'Coba ubah kata kunci atau filter.' : 'Dokumen yang disetujui otomatis tersimpan di sini.' }}" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($items->hasPages())
        <div class="card-footer">
            <span class="text-xs text-muted">Menampilkan {{ $items->count() }} dari {{ $items->total() }} arsip</span>
            {{ $items->links('partials.pagination') }}
        </div>
    @endif
</section>
@endsection
