@php
    $u = auth()->user();
    $r = request()->route()?->getName() ?? '';
    $initial = strtoupper(mb_substr($u->name, 0, 1));
    $unread = $u->unreadNotificationCount();
    $roleLabel = $u->isAdmin() ? 'Administrator' : 'User';
    $affiliations = implode(', ', $u->affiliationLabels());
    $is = fn (string ...$prefixes) => collect($prefixes)->contains(fn ($p) => str_starts_with($r, $p.'.'));
    $nav = $u->isAdmin()
        ? [
            'Menu utama' => [
                ['route' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'layout-dashboard', 'active' => $r === 'dashboard'],
                ['route' => 'documents.index', 'label' => 'Dokumen CoC', 'icon' => 'file-text', 'active' => $is('documents', 'assignments')],
                ['route' => 'monitoring.index', 'label' => 'Monitoring Dokumen', 'icon' => 'activity', 'active' => $is('monitoring')],
                ['route' => 'archives.index', 'label' => 'Arsip Dokumen', 'icon' => 'archive', 'active' => $is('archives')],
            ],
            'Administrasi' => array_values(array_filter([
                ['route' => 'templates.index', 'label' => 'Management Form', 'icon' => 'clipboard-list', 'active' => $is('templates')],
                ['route' => 'users.index', 'label' => 'Management Pengguna', 'icon' => 'users', 'active' => $is('users')],
                // Pengaturan (nilai config/coc.php) hanya untuk SE2K Mgr
                $u->isManager() ? ['route' => 'settings.edit', 'label' => 'Pengaturan', 'icon' => 'sliders', 'active' => $is('settings')] : null,
            ])),
        ]
        : [
            'Menu utama' => array_values(array_filter([
                ['route' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'layout-dashboard', 'active' => $r === 'dashboard'],
                ['route' => 'tasks.index', 'label' => 'Tugas Saya', 'icon' => 'clipboard-check', 'active' => $is('tasks', 'documents')],
                // Staff menugaskan personel pada dokumen yang ia buat atau ia terlibat di dalamnya
                $u->canAssignPersonnel() ? ['route' => 'assignments.index', 'label' => 'Penugasan', 'icon' => 'users', 'active' => $is('assignments')] : null,
                ['route' => 'approvals.index', 'label' => 'Persetujuan', 'icon' => 'stamp', 'active' => $is('approvals')],
            ])),
        ];
    $basePath = rtrim(parse_url(url('/'), PHP_URL_PATH) ?? '', '/');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <title>@yield('title', 'Dashboard') · CoC Management</title>
    @include('partials.head')
    {{-- Speculation Rules API: halaman tujuan diambil lebih dulu saat tautan di-hover. Tautan yang punya efek samping dikecualikan. --}}
    <script type="speculationrules">
    {
        "prefetch": [{
            "where": { "and": [
                { "href_matches": "{{ $basePath }}/*" },
                { "not": { "href_matches": "{{ $basePath }}/notifikasi/*" } },
                { "not": { "href_matches": "{{ $basePath }}/dokumen/*/pdf" } },
                { "not": { "href_matches": "{{ $basePath }}/arsip/*/unduh" } },
                { "not": { "selector_matches": "[data-no-prefetch], [target=_blank], [download]" } }
            ] },
            "eagerness": "moderate"
        }]
    }
    </script>
</head>
<body>
<a href="#main" class="skip-link">Lewati ke konten utama</a>

<div class="app-shell">
    <aside id="sidebar" class="sidebar" aria-label="Navigasi utama">
        <div class="sidebar-header">
            <a href="{{ route('dashboard') }}" class="brand" aria-label="CoC Management, PT Dirgantara Indonesia">
                <span class="brand-mark"><x-icon name="plane" size="19" /></span>
                <span class="brand-text">
                    <span class="brand-name">CoC Management</span>
                    <span class="brand-sub">PT Dirgantara Indonesia</span>
                </span>
            </a>
        </div>

        <nav class="sidebar-nav">
            @foreach ($nav as $group => $items)
                <p class="nav-section">{{ $group }}</p>
                @foreach ($items as $item)
                    <a href="{{ route($item['route']) }}" class="nav-item" data-tooltip="{{ $item['label'] }}" @if ($item['active']) aria-current="page" @endif>
                        <x-icon :name="$item['icon']" />
                        <span class="nav-label">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            @endforeach
        </nav>

        <div class="sidebar-footer">
            <button type="button" class="user-button" popovertarget="user-menu" style="anchor-name: --user-menu" data-tooltip="{{ $u->name }}">
                <span class="avatar">{{ $initial }}</span>
                <span class="user-meta">
                    <span class="user-name">{{ $u->name }}</span>
                    <span class="user-role">{{ $roleLabel }}{{ $affiliations ? ' · '.$affiliations : '' }}</span>
                </span>
                <x-icon name="chevrons-up-down" class="user-chevron" size="16" />
            </button>

            <div id="user-menu" popover class="menu w-64" data-placement="top-start" style="position-anchor: --user-menu">
                <div class="flex items-center gap-3 px-2.5 py-2">
                    <span class="avatar">{{ $initial }}</span>
                    <div class="min-w-0 leading-tight">
                        <p class="truncate text-[13px] font-semibold text-fg">{{ $u->name }}</p>
                        <p class="truncate text-xs text-muted">NIK {{ $u->nik }} · {{ $roleLabel }}</p>
                    </div>
                </div>
                @if ($affiliations)
                    <div class="flex flex-wrap gap-1 px-2.5 pb-2">
                        @foreach ($u->affiliationLabels() as $label)
                            <span class="chip">{{ $label }}</span>
                        @endforeach
                    </div>
                @endif
                <div class="menu-sep"></div>
                <p class="menu-label">Tema tampilan</p>
                <div class="theme-switch mx-1 mb-1.5">
                    <button type="button" data-theme-choice="light" aria-pressed="false"><x-icon name="sun" />Terang</button>
                    <button type="button" data-theme-choice="dark" aria-pressed="false"><x-icon name="moon" />Gelap</button>
                    <button type="button" data-theme-choice="system" aria-pressed="false"><x-icon name="monitor" />Sistem</button>
                </div>
                <div class="menu-sep"></div>
                <a class="menu-item" href="{{ route('notifications.index') }}">
                    <x-icon name="bell" /> Notifikasi
                    @if ($unread)
                        <span class="badge badge-red ms-auto">{{ $unread }}</span>
                    @endif
                </a>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button class="menu-item danger"><x-icon name="log-out" /> Keluar</button>
                </form>
            </div>
        </div>
    </aside>
    <div class="sidebar-backdrop" data-sidebar-close aria-hidden="true"></div>

    <div class="main-col">
        <header class="topbar">
            <button type="button" class="icon-btn" data-sidebar-toggle aria-controls="sidebar" aria-expanded="true" aria-label="Tampilkan atau ciutkan menu" data-tooltip="Tampilkan/ciutkan menu">
                <x-icon name="panel-left" />
            </button>

            <div class="ms-auto flex items-center gap-1">
                <button type="button" class="icon-btn" data-theme-toggle aria-label="Ganti tema terang/gelap" data-tooltip="Ganti tema">
                    <x-icon name="moon" class="dark:hidden" />
                    <x-icon name="sun" class="hidden dark:block" />
                </button>
                <a class="icon-btn" href="{{ route('notifications.index') }}" aria-label="Notifikasi{{ $unread ? ', '.$unread.' belum dibaca' : '' }}" data-tooltip="Notifikasi">
                    <x-icon name="bell" />
                    @if ($unread)
                        <span class="count-dot">{{ $unread > 9 ? '9+' : $unread }}</span>
                    @endif
                </a>
            </div>
        </header>

        <main id="main" class="content" tabindex="-1">
            @if ($errors->any())
                <div class="alert alert-error" role="alert">
                    <x-icon name="circle-alert" />
                    <div>
                        <p class="font-semibold">Periksa kembali isian:</p>
                        <ul>
                            @foreach ($errors->all() as $e)
                                <li>{{ $e }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>

<div class="toast-region" aria-live="polite">
    @if (session('ok'))
        <div class="toast toast-success" role="status" data-autohide="6000">
            <x-icon name="circle-check" />
            <div class="min-w-0 flex-1 pt-px">
                <p class="font-semibold">Berhasil</p>
                <p class="mt-0.5 text-muted">{{ session('ok') }}</p>
            </div>
            <button type="button" class="icon-btn size-7" data-toast-close aria-label="Tutup pesan"><x-icon name="x" class="size-4" /></button>
            <span class="toast-progress" aria-hidden="true"></span>
        </div>
    @endif
    @if (session('err'))
        <div class="toast toast-error" role="alert" data-autohide="10000">
            <x-icon name="circle-alert" />
            <div class="min-w-0 flex-1 pt-px">
                <p class="font-semibold">Tidak dapat diproses</p>
                <p class="mt-0.5 text-muted">{{ session('err') }}</p>
            </div>
            <button type="button" class="icon-btn size-7" data-toast-close aria-label="Tutup pesan"><x-icon name="x" class="size-4" /></button>
            <span class="toast-progress" aria-hidden="true"></span>
        </div>
    @endif
</div>

<template id="toast-template">
    <div class="toast" role="alert">
        <x-icon name="circle-alert" data-tone="error" />
        <x-icon name="circle-check" data-tone="success" />
        <div class="min-w-0 flex-1 pt-px">
            <p class="font-semibold" data-toast-title></p>
            <p class="mt-0.5 text-muted" data-toast-message></p>
        </div>
        <button type="button" class="icon-btn size-7" data-toast-close aria-label="Tutup pesan"><x-icon name="x" class="size-4" /></button>
        <span class="toast-progress" aria-hidden="true"></span>
    </div>
</template>

<dialog id="confirm-dialog" class="dialog" aria-labelledby="confirm-title">
    <form method="dialog" class="p-6">
        <div class="flex gap-4">
            <span class="tone-chip tone-amber"><x-icon name="triangle-alert" /></span>
            <div class="min-w-0">
                <h2 id="confirm-title" class="text-base font-semibold text-fg">Konfirmasi tindakan</h2>
                <p class="mt-1.5 text-[13px] leading-relaxed text-muted" data-confirm-message></p>
            </div>
        </div>
        <div class="mt-6 flex justify-end gap-2">
            <button value="cancel" class="btn">Batal</button>
            <button value="ok" class="btn btn-primary" data-confirm-ok autofocus>Ya, lanjutkan</button>
        </div>
    </form>
</dialog>

@stack('scripts')
</body>
</html>
