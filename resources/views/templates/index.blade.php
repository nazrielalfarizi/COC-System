@extends('layouts.app')
@section('title', 'Manajemen Form')
@section('content')
@php
    $statusBadge = ['active' => 'badge-green', 'draft' => 'badge-amber', 'retired' => 'badge-gray'];
    $statusLabel = ['active' => 'Aktif', 'draft' => 'Draft', 'retired' => 'Tidak aktif'];
@endphp

<x-page-header title="Manajemen Form" description="Template A (Form Major, EST/Form 248) dipakai setiap dokumen baru; Template B (Form Minor, EST/Form 241) dibuat sistem saat Form 248 berklasifikasi Minor." />

<div class="grid items-start gap-4 lg:gap-5 xl:grid-cols-2">
    @foreach (['A' => ['Template A', 'Form Major · EST/Form 248'], 'B' => ['Template B', 'Form Minor · EST/Form 241']] as $type => [$name, $sub])
        <section class="card overflow-hidden" aria-labelledby="tpl-{{ $type }}">
            <div class="card-header">
                <div class="flex items-center gap-3">
                    <span class="tone-chip {{ $type === 'A' ? 'tone-red' : 'tone-blue' }}"><x-icon name="clipboard-list" /></span>
                    <div>
                        <h2 id="tpl-{{ $type }}" class="card-title">{{ $name }}</h2>
                        <p class="card-description">{{ $sub }}</p>
                    </div>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Versi</th><th>Status</th><th class="text-right">Pertanyaan</th><th class="text-right">Dipakai dokumen</th><th class="text-right"><span class="sr-only">Aksi</span></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($templates[$type] ?? [] as $t)
                            <tr>
                                <td class="font-mono text-[12.5px] font-medium text-fg">v{{ $t->version }}</td>
                                <td><span class="badge badge-dot {{ $statusBadge[$t->status] }}">{{ $statusLabel[$t->status] }}</span></td>
                                <td class="text-right tabular-nums">{{ $t->questions_count }}</td>
                                <td class="text-right tabular-nums">{{ $t->documents_count }}</td>
                                <td class="text-right whitespace-nowrap">
                                    <a class="btn btn-ghost btn-sm" href="{{ route('templates.preview', $t) }}"><x-icon name="eye" /> Pratinjau</a>
                                    <a class="btn btn-sm" href="{{ route('templates.show', $t) }}">
                                        @if ($t->status === 'draft')
                                            <x-icon name="pencil" /> Edit
                                        @else
                                            <x-icon name="list-checks" /> Lihat
                                        @endif
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr class="is-empty"><td colspan="5"><x-empty-state icon="clipboard-list" title="Belum ada versi" class="py-8" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach
</div>

<div class="alert alert-info mt-5">
    <x-icon name="info" />
    <p>Versi yang sudah aktif tidak dapat diedit langsung. Buat versi baru, ubah pertanyaannya, lalu publikasikan. Dokumen lama tetap memakai versi saat dokumen dibuat.</p>
</div>
@endsection
