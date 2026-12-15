@extends('layouts.app')
@section('title', 'Notifikasi')
@section('content')
<x-page-header title="Notifikasi" description="Pemberitahuan penugasan, perubahan status, dan tugas persetujuan.">
    <x-slot:actions>
        <form method="post" action="{{ route('notifications.read-all') }}">
            @csrf
            <button class="btn"><x-icon name="check-check" /> Tandai semua terbaca</button>
        </form>
    </x-slot:actions>
</x-page-header>

<section class="card overflow-hidden" aria-label="Daftar notifikasi">
    <div class="divide-y divide-line">
        @forelse ($items as $n)
            <x-notification-item :notification="$n" />
        @empty
            <x-empty-state icon="bell" title="Belum ada notifikasi" text="Pemberitahuan penugasan dan persetujuan akan muncul di sini." />
        @endforelse
    </div>
    @if ($items->hasPages())
        <div class="card-footer">
            <span class="text-xs text-muted">Halaman {{ $items->currentPage() }} dari {{ $items->lastPage() }}</span>
            {{ $items->links('partials.pagination') }}
        </div>
    @endif
</section>
@endsection
