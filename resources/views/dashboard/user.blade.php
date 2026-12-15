@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
@php
    $now = now(config('coc.timezone'));
    $hour = (int) $now->format('G');
    $greeting = match (true) { $hour < 11 => 'Selamat pagi', $hour < 15 => 'Selamat siang', $hour < 18 => 'Selamat sore', default => 'Selamat malam' };
    $firstName = \Illuminate\Support\Str::of($user->name)->before('(')->trim()->explode(' ')->first();
@endphp

<x-page-header :title="$greeting.', '.$firstName" :description="$now->translatedFormat('l, j F Y').' · Ringkasan tugas dan persetujuan Anda'">
    <x-slot:actions>
        <a class="btn" href="{{ route('tasks.index') }}"><x-icon name="clipboard-list" /> Tugas Saya</a>
        @if ($user->canAuthor())
            <a class="btn btn-primary" href="{{ route('documents.create') }}"><x-icon name="plus" /> Buat Dokumen CoC</a>
        @endif
    </x-slot:actions>
</x-page-header>

<div class="flex flex-col gap-4 lg:gap-5">
    <div class="grid gap-4 sm:grid-cols-3 lg:gap-5">
        <x-stat-card label="Tugas Pengisian Aktif" :value="$tasks->count()" icon="clipboard-list" :href="route('tasks.index')" caption="Perlu diisi" />
        <x-stat-card label="Menunggu Tindakan Anda" :value="$approvals->count()" icon="stamp" :href="route('approvals.index')" caption="Verifikasi CVE / persetujuan AWO" />
        <x-stat-card label="Dokumen Terkirim" :value="$finished" icon="send" :href="route('tasks.index')" caption="Dokumen terkait yang sudah dikirim" />
    </div>

    <div class="grid items-start gap-4 lg:gap-5 xl:grid-cols-3">
        <section class="card overflow-hidden xl:col-span-2" aria-labelledby="tasks-title">
            <div class="card-header">
                <div>
                    <h2 id="tasks-title" class="card-title">Tugas Aktif</h2>
                    <p class="card-description">Panel yang ditugaskan kepada Anda, terlama di atas</p>
                </div>
                <a class="card-link" href="{{ route('tasks.index') }}">Lihat semua <x-icon name="arrow-right" /></a>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Dokumen</th><th>Panel</th><th>Usia</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($tasks as $d)
                            <tr>
                                <td class="w-full max-w-0">
                                    <div class="flex items-center gap-2">
                                        <a class="doc-number" href="{{ route('documents.show', $d) }}">{{ $d->booking_number }}</a>
                                        <x-form-type :doc="$d" />
                                    </div>
                                    <p class="mt-0.5 truncate text-muted" title="{{ $d->title }}">{{ $d->title }}</p>
                                </td>
                                <td class="min-w-28 text-fg-2">{{ $d->panelNamesFor($user) ?: 'Semua panel' }}</td>
                                <td class="whitespace-nowrap tabular-nums">{{ $d->ageInDays() }} hari</td>
                                <td><x-status-badge :status="$d->process_status" /></td>
                                <td class="text-right">
                                    <a class="btn btn-primary btn-sm" href="{{ route('documents.fill', $d) }}"><x-icon name="square-pen" /> Isi</a>
                                </td>
                            </tr>
                        @empty
                            <tr class="is-empty"><td colspan="5"><x-empty-state icon="clipboard-check" title="Tidak ada tugas pengisian" text="Tugas baru akan muncul di sini saat Anda ditugaskan pada sebuah panel." /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <div class="flex flex-col gap-4 lg:gap-5">
            <section class="card" aria-labelledby="approvals-title">
                <div class="card-header borderless">
                    <div>
                        <h2 id="approvals-title" class="card-title">Persetujuan</h2>
                        <p class="card-description">Verifikasi (CVE) dan persetujuan (AWO) untuk Anda</p>
                    </div>
                    <a class="card-link" href="{{ route('approvals.index') }}">Semua <x-icon name="arrow-right" /></a>
                </div>
                <div class="px-3 pt-1 pb-3">
                    @forelse ($approvals as $a)
                        <a class="list-row" href="{{ route('documents.show', $a->document) }}">
                            <span @class(['tone-chip', 'tone-indigo' => $a->kind === 'verified', 'tone-purple' => $a->kind !== 'verified'])><x-icon :name="$a->kind === 'verified' ? 'shield-check' : 'stamp'" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-mono text-[12.5px] font-medium text-fg">{{ $a->document->booking_number }}</span>
                                <span class="block truncate text-xs text-muted">{{ $a->kindLabel() }} · {{ $a->document->title }}</span>
                            </span>
                            <x-icon name="chevron-right" class="size-4 text-subtle" />
                        </a>
                    @empty
                        <x-empty-state icon="stamp" title="Tidak ada tugas persetujuan" class="py-6" />
                    @endforelse
                </div>
            </section>

            <section class="card" aria-labelledby="notif-title">
                <div class="card-header borderless">
                    <div>
                        <h2 id="notif-title" class="card-title">Notifikasi Terbaru</h2>
                        <p class="card-description">Penugasan dan perubahan status</p>
                    </div>
                    <a class="card-link" href="{{ route('notifications.index') }}">Semua <x-icon name="arrow-right" /></a>
                </div>
                <div class="px-3 pt-1 pb-3">
                    @forelse ($notifications as $n)
                        <x-notification-item :notification="$n" compact />
                    @empty
                        <x-empty-state icon="bell" title="Belum ada notifikasi" class="py-6" />
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
