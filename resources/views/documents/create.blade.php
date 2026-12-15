@extends('layouts.app')
@php($editing = isset($doc))
@section('title', $editing ? 'Ubah Dokumen CoC' : 'Buat Dokumen CoC')
@section('content')
<x-page-header :title="$editing ? 'Ubah Dokumen CoC' : 'Buat Dokumen CoC'" :description="$editing ? 'Perbarui identitas dokumen. Booking Number, Serial Number, dan tanggal pembuatan tidak dapat diubah.' : 'Setiap CoC dimulai dari Form Major (EST/Form 248). Booking Number menjadi identitas utama pada seluruh proses.'">
    <x-slot:breadcrumbs>
        <a href="{{ auth()->user()->isAdmin() ? route('documents.index') : route('tasks.index') }}">{{ auth()->user()->isAdmin() ? 'Dokumen CoC' : 'Tugas Saya' }}</a>
        <x-icon name="chevron-right" />
        @if ($editing)
            <a href="{{ route('documents.show', $doc) }}" class="font-mono">{{ $doc->booking_number }}</a>
            <x-icon name="chevron-right" />
            <span>Ubah identitas</span>
        @else
            <span>Dokumen baru</span>
        @endif
    </x-slot:breadcrumbs>
</x-page-header>

<form method="post" action="{{ $editing ? route('documents.update', $doc) : route('documents.store') }}" class="max-w-5xl" data-unsaved-guard>
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <div class="card divide-y divide-line">
        <fieldset class="grid gap-x-8 gap-y-5 p-5 lg:grid-cols-3 lg:p-6">
            <legend class="sr-only">Identitas dokumen</legend>
            <div>
                <span class="crit-num inline-grid">01</span>
                <h2 class="mt-3 text-sm font-semibold text-fg">Identitas dokumen</h2>
                <p class="mt-1 text-[13px] text-muted">Nomor dan tanggal ditetapkan otomatis oleh sistem.</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 lg:col-span-2">
                <div>
                    <p class="label">Booking Number <span class="req">*</span></p>
                    <div class="locked font-mono"><x-icon name="lock" />{{ $editing ? $doc->booking_number : $nextNumber }}</div>
                    <p class="hint">Dibuat otomatis oleh sistem{{ $editing ? '' : ' dan dipastikan saat disimpan' }}.</p>
                </div>
                <div>
                    <label class="label" for="revision">Revisi <span class="req">*</span></label>
                    <input type="text" id="revision" name="revision" value="{{ old('revision', $doc->revision ?? '00') }}" required class="font-mono">
                    @error('revision')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <p class="label">Jenis Dokumen Awal <span class="req">*</span></p>
                    <div class="locked"><x-icon name="file-text" />{{ $editing ? ($doc->form_type === 'major' ? 'Major (EST/Form 248)' : 'Minor (EST/Form 241)') : 'Major (EST/Form 248)' }}</div>
                    <p class="hint">{{ $editing && $doc->form_type === 'minor' ? 'Dibuat sistem dari Form 248 berklasifikasi Minor.' : 'Dokumen pertama selalu Form 248 (Template A). Semua No/N/A → lanjut ke Form 241.' }}</p>
                </div>
                <div>
                    <p class="label">Tanggal Pembuatan Dokumen <span class="req">*</span></p>
                    <div class="locked"><x-icon name="calendar" />{{ ($editing ? $doc->created_date : now(config('coc.timezone')))->translatedFormat('d M Y') }}</div>
                    <p class="hint">Dicatat saat dokumen pertama kali disimpan.</p>
                </div>
            </div>
        </fieldset>

        <fieldset class="grid gap-x-8 gap-y-5 p-5 lg:grid-cols-3 lg:p-6">
            <legend class="sr-only">Detail perubahan</legend>
            <div>
                <span class="crit-num inline-grid">02</span>
                <h2 class="mt-3 text-sm font-semibold text-fg">Detail perubahan</h2>
                <p class="mt-1 text-[13px] text-muted">Jelaskan perubahan yang diklasifikasikan dan produk yang terdampak.</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 lg:col-span-2">
                <div class="sm:col-span-2">
                    <label class="label" for="title">Judul Dokumen <span class="req">*</span></label>
                    <input type="text" id="title" name="title" value="{{ old('title', $doc->title ?? '') }}" placeholder="Masukkan judul dokumen" required>
                    @error('title')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="reason">Alasan <span class="req">*</span></label>
                    <textarea id="reason" name="reason" rows="3" placeholder="Jelaskan alasan pembuatan atau perubahan dokumen" required>{{ old('reason', $doc->reason ?? '') }}</textarea>
                    @error('reason')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="product_type">Produk <span class="req">*</span></label>
                    <input type="text" id="product_type" name="product_type" value="{{ old('product_type', $doc->product_type ?? '') }}" placeholder="Contoh: CN-235" required>
                    @error('product_type')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <p class="label">Serial Number <span class="req">*</span></p>
                    <div class="locked font-mono"><x-icon name="lock" />{{ $editing ? $doc->serial_number : $nextSerial }}</div>
                    @unless ($editing)
                        <p class="hint">Dibuat otomatis oleh sistem dan dipastikan saat disimpan.</p>
                    @endunless
                </div>
            </div>
        </fieldset>

        {{-- Rujukan & target tidak diisi saat membuat dokumen; dilengkapi lewat Ubah Identitas --}}
        @if ($editing)
            <fieldset class="grid gap-x-8 gap-y-5 p-5 lg:grid-cols-3 lg:p-6">
                <legend class="sr-only">Rujukan dan target</legend>
                <div>
                    <span class="crit-num inline-grid">03</span>
                    <h2 class="mt-3 text-sm font-semibold text-fg">Rujukan &amp; target</h2>
                    <p class="mt-1 text-[13px] text-muted">Opsional. Dapat dilengkapi kemudian.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 lg:col-span-2">
                    <div>
                        <label class="label" for="approval_target">Target Approval</label>
                        <input type="text" id="approval_target" name="approval_target" value="{{ old('approval_target', $doc->approval_target) }}" placeholder="Contoh: DGCA / Internal DOA">
                        @error('approval_target')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    @if ($doc->form_type === 'minor')
                        <div>
                            <p class="label">D. Reference (EST/Form 248)</p>
                            <div class="locked font-mono"><x-icon name="lock" />{{ $doc->reference_number ?: '–' }}</div>
                            <p class="hint">Bagian D pada Form 241, diisi sistem dengan Booking Number Form 248 asal.</p>
                        </div>
                    @endif
                </div>
            </fieldset>
        @endif
    </div>

    <div class="action-bar">
        <x-back-to-documents class="btn-ghost" />
        <div class="flex flex-wrap items-center gap-2">
            {{-- Saat membuat dokumen, Batal sama dengan Kembali; saat mengubah, Batal kembali ke detail dokumen --}}
            @if ($editing)
                <a class="btn btn-ghost" href="{{ route('documents.show', $doc) }}">Batal</a>
            @endif
            <button class="btn btn-primary"><x-icon name="check" /> {{ $editing ? 'Simpan Perubahan' : (auth()->user()->canAssignPersonnel() ? 'Simpan Lanjut Penugasan' : 'Simpan Dokumen') }}</button>
        </div>
    </div>
</form>
@endsection
