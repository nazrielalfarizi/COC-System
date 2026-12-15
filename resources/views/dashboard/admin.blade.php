@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
@php
    $now = now(config('coc.timezone'));
    $hour = (int) $now->format('G');
    $greeting = match (true) { $hour < 11 => 'Selamat pagi', $hour < 15 => 'Selamat siang', $hour < 18 => 'Selamat sore', default => 'Selamat malam' };
    $firstName = \Illuminate\Support\Str::of(auth()->user()->name)->before('(')->trim()->explode(' ')->first();
    $total = $pipeline->sum('count');
    $share = fn (int $n) => $total ? (int) round($n / $total * 100) : 0;
@endphp

<x-page-header :title="$greeting.', '.$firstName" :description="$now->translatedFormat('l, j F Y').' · Ringkasan dokumen Classification of Changes'">
    <x-slot:actions>
        <a class="btn" href="{{ route('monitoring.index') }}"><x-icon name="activity" /> Monitoring</a>
    </x-slot:actions>
</x-page-header>

<div class="flex flex-col gap-4 lg:gap-5">
    <div class="grid gap-4 sm:grid-cols-2 lg:gap-5 xl:grid-cols-4">
        <x-stat-card label="Total Dokumen CoC" :value="$stats['total']" icon="file-text" :href="route('documents.index')" :caption="$monthTotal.' dibuat bulan ini'" />
        <x-stat-card label="Menunggu Penugasan" :value="$stats['unassigned']" icon="user-x" :href="route('documents.index', ['status' => 'belum_ditugaskan'])" caption="Perlu ditindaklanjuti" />
        <x-stat-card label="Dalam Pengerjaan" :value="$stats['working']" icon="clock" :href="route('monitoring.index')" caption="Form 248 atau Form 241 aktif" />
        <x-stat-card label="Mengerjakan Form 241" :value="$stats['minor_working']" icon="square-pen" :href="route('documents.index', ['form' => 'minor'])" caption="Lanjutan Form 248 Minor" />
    </div>

    <div class="grid gap-4 lg:gap-5 xl:grid-cols-3">
        {{-- Alur dokumen: bar segmen tipis + daftar status (daftar = tampilan tabel dari grafik) --}}
        <section class="card xl:col-span-2" aria-labelledby="pipeline-title">
            <div class="card-header borderless">
                <div>
                    <h2 id="pipeline-title" class="card-title">Alur Dokumen</h2>
                    <p class="card-description">Sebaran {{ $total }} dokumen menurut status proses</p>
                </div>
                <a class="card-link" href="{{ route('monitoring.index') }}">Monitoring <x-icon name="arrow-right" /></a>
            </div>
            <div class="card-body pt-4">
                @if ($total)
                    <div class="status-bar" role="group" aria-label="Sebaran dokumen per status proses">
                        @foreach ($pipeline->where('count', '>', 0) as $s)
                            <a href="{{ route('documents.index', ['status' => $s['key']]) }}" class="tone-{{ $s['tone'] }}" style="flex: {{ $s['count'] }} 1 0%"
                               data-tooltip="{{ $s['label'] }}: {{ $s['count'] }} dokumen ({{ $share($s['count']) }}%)"
                               aria-label="{{ $s['label'] }}: {{ $s['count'] }} dokumen, {{ $share($s['count']) }} persen"></a>
                        @endforeach
                    </div>
                @else
                    <div class="h-2 rounded-full bg-surface-3"></div>
                @endif

                <ul class="mt-4 divide-y divide-line/70">
                    @foreach ($pipeline as $s)
                        <li>
                            <a href="{{ route('documents.index', ['status' => $s['key']]) }}" class="group -mx-2 flex items-center gap-3 rounded-md px-2 py-2.5 transition-colors hover:bg-surface-2 {{ $s['count'] ? '' : 'opacity-55' }}">
                                <span class="swatch bg-tone tone-{{ $s['tone'] }}"></span>
                                <span class="min-w-0 flex-1 truncate text-[13px] text-fg-2 group-hover:text-fg">{{ $s['label'] }}</span>
                                <span class="w-10 text-right text-[13px] font-semibold text-fg tabular-nums">{{ $s['count'] }}</span>
                                <span class="w-11 text-right text-xs text-muted tabular-nums">{{ $share($s['count']) }}%</span>
                                <x-icon name="chevron-right" class="size-4 text-subtle opacity-0 transition-opacity group-hover:opacity-100" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section class="card flex flex-col" aria-labelledby="attention-title">
            <div class="card-header borderless">
                <div>
                    <h2 id="attention-title" class="card-title">Perlu Perhatian</h2>
                    <p class="card-description">Prioritas untuk ditindaklanjuti</p>
                </div>
                <a class="card-link" href="{{ route('monitoring.index') }}">Detail <x-icon name="arrow-right" /></a>
            </div>
            <div class="flex-1 px-3 pt-2">
                @foreach ($attention as $a)
                    <a href="{{ $a['url'] }}" class="list-row {{ $a['count'] ? '' : 'opacity-60' }}">
                        <span class="tone-chip tone-{{ $a['tone'] }}"><x-icon :name="$a['icon']" /></span>
                        <span class="min-w-0 flex-1 text-[13px] leading-snug font-medium text-fg-2">{{ $a['label'] }}</span>
                        <span class="badge {{ $a['count'] ? 'badge-outline text-fg' : 'badge-outline text-muted' }} tabular-nums">{{ $a['count'] }}</span>
                        <x-icon name="chevron-right" class="size-4 text-subtle" />
                    </a>
                @endforeach
            </div>
            <div class="m-5 mt-3 rounded-lg bg-surface-2 p-4 ring-1 ring-line ring-inset">
                <div class="flex items-baseline justify-between gap-3">
                    <span class="text-[13px] font-medium text-fg-2">Penyelesaian bulan ini</span>
                    <span class="text-lg font-semibold text-fg">{{ $completion }}%</span>
                </div>
                <div class="meter mt-2.5" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $completion }}" aria-label="Penyelesaian bulan ini">
                    <span style="width: {{ $completion }}%"></span>
                </div>
                <p class="mt-2 text-xs text-muted">{{ $monthDone }} dari {{ $monthTotal }} dokumen bulan ini telah disetujui atau ditutup</p>
            </div>
        </section>
    </div>

    <div class="grid gap-4 lg:gap-5 xl:grid-cols-3">
        <section class="card overflow-hidden xl:col-span-2" aria-labelledby="recent-title">
            <div class="card-header">
                <div>
                    <h2 id="recent-title" class="card-title">Dokumen Terbaru</h2>
                    <p class="card-description">Perkembangan dokumen CoC terbaru</p>
                </div>
                <a class="card-link" href="{{ route('documents.index') }}">Lihat semua <x-icon name="arrow-right" /></a>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Dokumen</th><th>Status</th><th>Tanggal Pembuatan</th><th><span class="sr-only">Aksi</span></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($recent as $d)
                            <tr>
                                <td class="w-full max-w-0">
                                    <div class="flex items-center gap-2">
                                        <a class="doc-number" href="{{ route('documents.show', $d) }}">{{ $d->booking_number }}</a>
                                        <x-form-type :doc="$d" />
                                    </div>
                                    <p class="mt-0.5 truncate text-muted" title="{{ $d->title }}">{{ $d->title }}</p>
                                </td>
                                <td><x-status-badge :status="$d->process_status" /></td>
                                <td class="whitespace-nowrap">
                                    <span class="text-fg-2">{{ $d->created_date->translatedFormat('d M Y') }}</span>
                                    <p class="text-xs text-muted">Usia {{ $d->ageInDays() }} hari</p>
                                </td>
                                <td class="text-right">
                                    <a class="btn btn-ghost btn-sm btn-icon" href="{{ route('documents.show', $d) }}" aria-label="Detail {{ $d->booking_number }}" data-tooltip="Lihat detail"><x-icon name="chevron-right" /></a>
                                </td>
                            </tr>
                        @empty
                            <tr class="is-empty"><td colspan="4"><x-empty-state title="Belum ada dokumen" text="Dokumen CoC yang dibuat akan tampil di sini." /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card" aria-labelledby="log-title">
            <div class="card-header">
                <div>
                    <h2 id="log-title" class="card-title">Log Aktivitas</h2>
                    <p class="card-description">Tindakan terbaru pada dokumen</p>
                </div>
            </div>
            <div class="card-body">
                @forelse ($activities as $log)
                    <div class="timeline-item">
                        @if ($log->user)
                            <span class="avatar avatar-sm">{{ strtoupper(mb_substr($log->user->name, 0, 1)) }}</span>
                        @else
                            <span class="avatar avatar-sm avatar-muted"><x-icon name="layers" size="14" /></span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <div class="flex items-baseline gap-2">
                                <p class="min-w-0 flex-1 truncate text-[13px] font-medium text-fg">{{ $log->user?->name ?? 'Sistem' }}</p>
                                <time class="shrink-0 text-xs text-subtle" datetime="{{ $log->created_at->toIso8601String() }}" title="{{ $log->created_at->timezone(config('coc.timezone'))->translatedFormat('d M Y H:i') }}">{{ $log->created_at->diffForHumans() }}</time>
                            </div>
                            <a href="{{ route('documents.show', $log->subject_id) }}" class="mt-0.5 line-clamp-2 text-[13px] leading-snug text-muted transition-colors hover:text-fg" title="{{ $log->summary }}">{{ $log->summary }}</a>
                        </div>
                    </div>
                @empty
                    <x-empty-state icon="history" title="Belum ada aktivitas" text="Tindakan pada dokumen akan tercatat di sini." />
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
