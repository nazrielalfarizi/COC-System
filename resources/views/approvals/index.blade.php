@extends('layouts.app')
@section('title', 'Persetujuan')
@section('content')
<x-page-header title="Persetujuan" description="Approval Request yang ditujukan kepada Anda: verifikasi sebagai Verified By (CVE) atau persetujuan sebagai Approved By (AWO). Verifikasi CVE selesai lebih dulu sebelum AWO menyetujui." />

<div class="grid items-start gap-4 lg:gap-5 xl:grid-cols-5">
    <section class="card overflow-hidden xl:col-span-3" aria-labelledby="pending-title">
        <div class="card-header">
            <div>
                <h2 id="pending-title" class="card-title">Menunggu tindakan</h2>
                <p class="card-description">Tinjau jawaban lalu verifikasi/setujui atau kembalikan untuk revisi</p>
            </div>
            <span class="badge badge-purple tabular-nums">{{ $pending->count() }}</span>
        </div>
        <div class="divide-y divide-line">
            @forelse ($pending as $a)
                <div class="flex flex-wrap items-center gap-x-4 gap-y-3 px-5 py-4">
                    @php($isVerify = $a->kind === 'verified')
                    <span @class(['tone-chip', 'tone-indigo' => $isVerify, 'tone-purple' => ! $isVerify])><x-icon :name="$isVerify ? 'shield-check' : 'stamp'" /></span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <a class="doc-number" href="{{ route('documents.show', $a->document) }}">{{ $a->document->booking_number }}</a>
                            <x-form-type :doc="$a->document" />
                            <x-final-badge :value="$a->document->final_status" />
                            <span @class(['badge', 'badge-indigo' => $isVerify, 'badge-purple' => ! $isVerify])>{{ $isVerify ? 'Verifikasi CVE' : 'Persetujuan AWO' }}</span>
                        </div>
                        <p class="mt-1 truncate text-[13px] text-fg-2">{{ $a->document->title }}</p>
                        <p class="mt-0.5 text-xs text-muted">SN <span class="font-mono">{{ $a->document->serial_number }}</span>@if ($a->document->parent) · Form 248 <span class="font-mono">{{ $a->document->parent->booking_number }}</span>@endif · diajukan {{ $a->created_at->timezone(config('coc.timezone'))->translatedFormat('d M Y, H:i') }}</p>
                    </div>
                    <a class="btn btn-primary btn-sm" href="{{ route('documents.show', $a->document) }}">{{ $isVerify ? 'Tinjau & Verifikasi' : 'Tinjau & Putuskan' }} <x-icon name="arrow-right" /></a>
                </div>
            @empty
                <x-empty-state icon="circle-check" title="Tidak ada permintaan persetujuan" text="Semua permintaan sudah ditindaklanjuti." />
            @endforelse
        </div>
    </section>

    <section class="card xl:col-span-2" aria-labelledby="history-title">
        <div class="card-header">
            <div>
                <h2 id="history-title" class="card-title">Riwayat tindakan saya</h2>
                <p class="card-description">Verifikasi dan keputusan persetujuan yang pernah Anda berikan</p>
            </div>
        </div>
        <div class="card-body">
            @forelse ($history as $a)
                <div class="timeline-item">
                    <span class="avatar avatar-sm {{ $a->action === 'approve' ? '' : 'avatar-muted' }}">
                        <x-icon :name="$a->action === 'approve' ? 'check' : 'x'" size="14" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-doc-number :doc="$a->document" :link="$viewable->contains($a->coc_document_id)" />
                            <span @class(['badge', 'badge-green' => $a->action === 'approve', 'badge-red' => $a->action !== 'approve'])>{{ $a->actionLabel() }}</span>
                        </div>
                        <p class="mt-1 text-xs text-muted">{{ $a->kindLabel() }} · {{ $a->acted_at?->timezone(config('coc.timezone'))->translatedFormat('d M Y, H:i') }}</p>
                        @if ($a->comment)
                            <p class="mt-2 rounded-lg bg-surface-2 px-3 py-2 text-[13px] text-fg-2 ring-1 ring-line ring-inset">“{{ $a->comment }}”</p>
                        @endif
                    </div>
                </div>
            @empty
                <x-empty-state icon="history" title="Belum ada riwayat" class="py-6" />
            @endforelse
        </div>
    </section>
</div>
@endsection
