@extends('layouts.app')
@section('title', 'Management Pengguna')
@section('content')
@php($filtered = filled(request('q')) || filled(request('aff')))

<x-page-header title="Management Pengguna" description="Data pengguna, peran akun, dan afiliasi panel.">
    <x-slot:actions>
        <a class="btn btn-primary" href="{{ route('users.create') }}"><x-icon name="user-plus" /> Tambah Pengguna</a>
    </x-slot:actions>
</x-page-header>

<section class="card overflow-hidden" aria-label="Daftar pengguna">
    <form class="toolbar" method="get" role="search">
        <div class="input-icon min-w-64 flex-1">
            <x-icon name="search" />
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama, NIK, email…" aria-label="Cari pengguna">
        </div>
        <select name="aff" data-autosubmit aria-label="Filter afiliasi">
            <option value="">Semua afiliasi</option>
            @foreach (\App\Models\UserAffiliation::TYPES as $key => $label)
                <option value="{{ $key }}" @selected(request('aff') == $key)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn"><x-icon name="search" /> Cari</button>
        @if ($filtered)
            <a class="btn btn-ghost" href="{{ route('users.index') }}"><x-icon name="filter-x" /> Reset</a>
        @endif
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Pengguna</th><th>NIK</th><th>Peran</th><th>Afiliasi</th><th>Status</th><th class="text-right"><span class="sr-only">Aksi</span></th></tr>
            </thead>
            <tbody>
                @forelse ($users as $u)
                    <tr>
                        <td class="min-w-60">
                            <div class="flex items-center gap-3">
                                <span class="avatar {{ $u->is_active ? '' : 'avatar-muted' }}">{{ strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                                <div class="min-w-0">
                                    <p class="truncate font-medium text-fg">{{ $u->name }}</p>
                                    <p class="truncate text-xs text-muted">{{ $u->email }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="font-mono text-[12.5px] whitespace-nowrap">{{ $u->nik }}</td>
                        <td>
                            @if ($u->isAdmin())
                                <span class="badge badge-purple"><x-icon name="shield-check" size="13" /> Admin</span>
                            @else
                                <span class="badge badge-gray"><x-icon name="user" size="13" /> User</span>
                            @endif
                        </td>
                        <td>
                            <div class="flex max-w-md flex-wrap gap-1">
                                @forelse ($u->affiliationLabels() as $label)
                                    <span class="chip">{{ $label }}</span>
                                @empty
                                    <span class="text-subtle">–</span>
                                @endforelse
                            </div>
                        </td>
                        <td>
                            @if ($u->is_active)
                                <span class="badge badge-dot badge-green">Aktif</span>
                            @else
                                <span class="badge badge-dot badge-gray">Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-right"><a class="btn btn-sm" href="{{ route('users.edit', $u) }}"><x-icon name="pencil" /> Edit</a></td>
                    </tr>
                @empty
                    <tr class="is-empty"><td colspan="6"><x-empty-state icon="users" title="Tidak ada pengguna yang cocok" text="Coba ubah kata kunci atau filter afiliasi." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($users->hasPages())
        <div class="card-footer">
            <span class="text-xs text-muted">Menampilkan {{ $users->count() }} dari {{ $users->total() }} pengguna</span>
            {{ $users->links('partials.pagination') }}
        </div>
    @endif
</section>
@endsection
