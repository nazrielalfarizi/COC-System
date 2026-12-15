{{-- Tombol Kembali ke daftar dokumen: Dokumen CoC untuk Admin, Tugas Saya untuk User (sama dengan breadcrumb) --}}
@php
    $isAdmin = auth()->user()->isAdmin();
@endphp
<a {{ $attributes->class('btn') }} href="{{ route($isAdmin ? 'documents.index' : 'tasks.index') }}" data-tooltip="Kembali ke {{ $isAdmin ? 'Dokumen CoC' : 'Tugas Saya' }}"><x-icon name="arrow-left" /> Kembali</a>
