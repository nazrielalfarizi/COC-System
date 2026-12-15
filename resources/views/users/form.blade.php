@extends('layouts.app')
@section('title', $user->exists ? 'Edit Pengguna' : 'Tambah Pengguna')
@section('content')
@php
    $aff = old('aff', $user->exists ? $user->affiliations->whereIn('type', ['staff', 'spv', 'mgr'])->pluck('type')->all() : []);
    $cve = old('cve_panels', $user->exists ? $user->affiliations->where('type', 'cve')->pluck('panel_id')->all() : []);
    $awo = old('awo_panels', $user->exists ? $user->affiliations->where('type', 'awo')->pluck('panel_id')->all() : []);
@endphp

<x-page-header :title="$user->exists ? 'Edit Pengguna' : 'Tambah Pengguna'" description="Satu orang dapat memiliki lebih dari satu afiliasi. CVE dan AWO selalu terikat panel.">
    <x-slot:breadcrumbs>
        <a href="{{ route('users.index') }}">Management Pengguna</a>
        <x-icon name="chevron-right" />
        <span>{{ $user->exists ? $user->name : 'Pengguna baru' }}</span>
    </x-slot:breadcrumbs>
</x-page-header>

<form method="post" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="card max-w-4xl" data-unsaved-guard>
    @csrf
    @if ($user->exists)
        @method('PUT')
    @endif

    <div class="divide-y divide-line">
        <fieldset class="grid gap-x-8 gap-y-5 p-5 lg:grid-cols-3 lg:p-6">
            <legend class="sr-only">Identitas</legend>
            <div class="lg:col-span-1">
                <h2 class="text-sm font-semibold text-fg">Identitas</h2>
                <p class="mt-1 text-[13px] text-muted">NIK dipakai sebagai username saat login.</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 lg:col-span-2">
                <div>
                    <label class="label" for="nik">NIK <span class="req">*</span></label>
                    <input type="text" id="nik" name="nik" value="{{ old('nik', $user->nik) }}" required class="font-mono">
                    @error('nik')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="name">Nama <span class="req">*</span></label>
                    <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required>
                    @error('name')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="email">Email <span class="req">*</span></label>
                    <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required>
                    @error('email')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                @if ($user->exists)
                    <div class="sm:col-span-2">
                        <p class="label">Tanda tangan (dummy)</p>
                        <img src="{{ \App\Support\DummySignature::dataUri($user) }}" alt="Tanda tangan dummy {{ $user->name }}" width="{{ \App\Support\DummySignature::WIDTH * 1.4 }}" height="{{ \App\Support\DummySignature::HEIGHT * 1.4 }}" class="rounded-lg border border-line bg-white">
                        <p class="hint">Dibuat otomatis dari nama dan NIK. Dicetak di kolom Signature PDF setelah pengguna ini mengirim form, memverifikasi, atau menyetujui dokumen.</p>
                    </div>
                @endif
            </div>
        </fieldset>

        <fieldset class="grid gap-x-8 gap-y-5 p-5 lg:grid-cols-3 lg:p-6">
            <legend class="sr-only">Akses</legend>
            <div>
                <h2 class="text-sm font-semibold text-fg">Akses</h2>
                <p class="mt-1 text-[13px] text-muted">Peran akun menentukan menu yang dapat dibuka.</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 lg:col-span-2">
                <div>
                    <label class="label" for="role">Peran akun <span class="req">*</span></label>
                    <select id="role" name="role">
                        <option value="user" @selected(old('role', $user->role) == 'user')>User</option>
                        <option value="admin" @selected(old('role', $user->role) == 'admin')>Admin</option>
                    </select>
                </div>
                <div>
                    <label class="label" for="password">Password @unless ($user->exists)<span class="req">*</span>@endunless</label>
                    <input type="password" id="password" name="password" autocomplete="new-password" placeholder="{{ $user->exists ? 'Kosongkan jika tidak diubah' : '' }}">
                    <p class="hint">Min. 8 karakter. Tidak dipakai bila login lewat SSO.</p>
                    @error('password')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <input type="hidden" name="is_active" value="0">
                    <label class="choice w-fit">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))>
                        Akun aktif
                    </label>
                </div>
            </div>
        </fieldset>

        <fieldset class="grid gap-x-8 gap-y-5 p-5 lg:grid-cols-3 lg:p-6">
            <legend class="sr-only">Afiliasi</legend>
            <div>
                <h2 class="text-sm font-semibold text-fg">Afiliasi</h2>
                <p class="mt-1 text-[13px] text-muted">Afiliasi SE2K serta panel tempat pengguna bertugas sebagai CVE atau AWO.</p>
            </div>
            <div class="flex flex-col gap-5 lg:col-span-2">
                <div>
                    <p class="label">Afiliasi SE2K</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach (['staff' => 'SE2K Staff (User)', 'spv' => 'SE2K Spv (Admin)', 'mgr' => 'SE2K Mgr (Admin)'] as $key => $label)
                            <label class="choice">
                                <input type="checkbox" name="aff[]" value="{{ $key }}" @checked(in_array($key, $aff))>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <p class="label">CVE (Design Office) pada panel</p>
                    <div class="panel-check">
                        @foreach ($panels as $p)
                            <label title="{{ $p->label() }}"><input type="checkbox" name="cve_panels[]" value="{{ $p->id }}" @checked(in_array($p->id, $cve))>{{ $p->number }}</label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <p class="label">AWO (Airworthiness Office) pada panel</p>
                    <div class="panel-check">
                        @foreach ($panels as $p)
                            <label title="{{ $p->label() }}"><input type="checkbox" name="awo_panels[]" value="{{ $p->id }}" @checked(in_array($p->id, $awo))>{{ $p->number }}</label>
                        @endforeach
                    </div>
                </div>
            </div>
        </fieldset>
    </div>

    <div class="card-footer justify-end rounded-b-xl bg-surface-2/60">
        <a class="btn btn-ghost" href="{{ route('users.index') }}">Batal</a>
        <button class="btn btn-primary"><x-icon name="save" /> Simpan</button>
    </div>
</form>
@endsection
