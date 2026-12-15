@extends('layouts.app')
@section('title', 'Tugas Saya')
@section('content')
<x-page-header title="Tugas Saya" description="List of Relevant CoC: hanya dokumen yang Anda buat atau yang panelnya ditugaskan kepada Anda." />

<section class="card overflow-hidden" aria-label="Daftar tugas">
    <form class="toolbar" method="get" role="search">
        <div class="input-icon min-w-64 flex-1">
            <x-icon name="search" />
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari booking number, judul, serial number…" aria-label="Cari tugas">
        </div>
        <button class="btn"><x-icon name="search" /> Cari</button>
        @if (filled(request('q')))
            <a class="btn btn-ghost" href="{{ route('tasks.index') }}"><x-icon name="filter-x" /> Reset</a>
        @endif
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Dokumen</th><th>Serial Number</th><th>Panel / Peran Saya</th><th>Usia</th>
                    <th>Status Proses</th><th>Status Akhir</th><th class="text-right"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($docs as $d)
                    @php
                        $panels = $d->panelNamesFor($user);
                        $roles = $d->personnel->where('user_id', $user->id)->map(fn ($p) => \App\Models\PersonnelAssignment::KINDS[$p->kind])->implode(', ');
                    @endphp
                    <tr>
                        <td class="min-w-64">
                            <div class="flex items-center gap-2">
                                <a class="doc-number" href="{{ route('documents.show', $d) }}">{{ $d->booking_number }}</a>
                                <x-form-type :doc="$d" />
                            </div>
                            <p class="mt-0.5 line-clamp-1 text-muted" title="{{ $d->title }}">{{ $d->title }}</p>
                            @if ($d->parent)
                                <p class="mt-0.5 text-xs text-muted">dari Form 248 <span class="font-mono">{{ $d->parent->booking_number }}</span></p>
                            @endif
                        </td>
                        <td class="font-mono text-[12.5px] whitespace-nowrap">{{ $d->serial_number }}</td>
                        <td>
                            <span class="text-fg-2">{{ $panels ?: ($d->created_by === $user->id ? 'Pembuat (semua panel)' : '–') }}</span>
                            @if ($roles)
                                <p class="text-xs text-muted">{{ $roles }}</p>
                            @endif
                        </td>
                        <td class="whitespace-nowrap tabular-nums">{{ $d->ageInDays() }} hari</td>
                        <td><x-status-badge :status="$d->process_status" /></td>
                        <td><x-final-badge :value="$d->final_status" /></td>
                        <td class="text-right whitespace-nowrap">
                            @if ($d->isEditable() && ($panels || $user->canAuthor()))
                                <a class="btn btn-primary btn-sm" href="{{ route('documents.fill', $d) }}"><x-icon name="square-pen" /> Isi</a>
                            @else
                                <a class="btn btn-sm" href="{{ route('documents.show', $d) }}"><x-icon name="eye" /> Lihat</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr class="is-empty">
                        <td colspan="7">
                            <x-empty-state icon="clipboard-check" title="{{ filled(request('q')) ? 'Tidak ada dokumen yang cocok' : 'Belum ada tugas' }}" text="{{ filled(request('q')) ? 'Coba kata kunci lain.' : 'Belum ada dokumen yang ditugaskan kepada Anda.' }}" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
