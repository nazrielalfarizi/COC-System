<!DOCTYPE html>
<html lang="id">
<head>
    <title>Login · CoC Management</title>
    @include('partials.head')
</head>
<body>
<div class="grid min-h-dvh lg:grid-cols-[minmax(0,1.05fr)_minmax(0,1fr)]">
    <aside class="auth-hero" aria-label="Tentang aplikasi">
        <div class="relative flex flex-1 flex-col justify-between p-10 xl:p-14">
            <div class="flex items-center gap-3">
                <span class="brand-mark size-10"><x-icon name="plane" size="21" /></span>
                <div class="leading-tight">
                    <p class="text-[15px] font-semibold">CoC Management</p>
                    <p class="text-[13px] text-white/65">PT Dirgantara Indonesia</p>
                </div>
            </div>

            <div class="max-w-lg">
                <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-white/85 ring-1 ring-white/15 backdrop-blur">
                    <x-icon name="shield-check" size="14" /> Design Organization Approval · SE2K
                </p>
                <h1 class="mt-6 text-4xl leading-[1.1] font-semibold tracking-tight text-balance xl:text-[2.75rem]">Classification of Changes, dari pengisian hingga arsip.</h1>
                <p class="mt-4 text-[15px] leading-relaxed text-pretty text-white/70">Kelola Form 248 dan Form 241, penugasan Questioner Panel, verifikasi CVE dan persetujuan AWO, serta arsip PDF dalam satu alur kerja yang terlacak.</p>

                <ul class="mt-10 grid gap-4 text-sm text-white/85">
                    <li class="flex items-center gap-3"><span class="grid size-8 place-items-center rounded-lg bg-white/10 ring-1 ring-white/15"><x-icon name="users" size="16" /></span> Penugasan panel CVE / AWO per pertanyaan</li>
                    <li class="flex items-center gap-3"><span class="grid size-8 place-items-center rounded-lg bg-white/10 ring-1 ring-white/15"><x-icon name="stamp" size="16" /></span> Verifikasi CVE, lalu persetujuan AWO</li>
                    <li class="flex items-center gap-3"><span class="grid size-8 place-items-center rounded-lg bg-white/10 ring-1 ring-white/15"><x-icon name="archive" size="16" /></span> Finished CoC Database beserta PDF</li>
                </ul>
            </div>

            <p class="text-xs text-white/45">© {{ now()->year }} PT Dirgantara Indonesia · Sistem internal</p>
        </div>
    </aside>

    <main class="relative flex flex-col bg-canvas">
        <div class="flex items-center justify-between p-5 lg:justify-end">
            <div class="flex items-center gap-2.5 lg:hidden">
                <span class="brand-mark"><x-icon name="plane" size="19" /></span>
                <div class="leading-tight">
                    <p class="text-sm font-semibold text-fg">CoC Management</p>
                    <p class="text-xs text-muted">PT Dirgantara Indonesia</p>
                </div>
            </div>
            <button type="button" class="icon-btn" data-theme-toggle aria-label="Ganti tema terang/gelap">
                <x-icon name="moon" class="dark:hidden" />
                <x-icon name="sun" class="hidden dark:block" />
            </button>
        </div>

        <div class="flex flex-1 items-center justify-center px-5 pb-16">
            <div class="w-full max-w-[25rem]">
                <h2 class="text-2xl font-semibold tracking-tight text-fg">Masuk ke akun Anda</h2>
                <p class="mt-1.5 text-sm text-muted">Gunakan NIK dan password untuk melanjutkan.</p>

                <form method="post" action="{{ url('/login') }}" class="mt-8 flex flex-col gap-5">
                    @csrf
                    <fieldset>
                        <legend class="label">Peran akun</legend>
                        <div class="role-switch">
                            <label><input type="radio" name="role" value="admin" @checked(old('role', 'admin') === 'admin')><x-icon name="shield-check" size="16" /> Admin</label>
                            <label><input type="radio" name="role" value="user" @checked(old('role') === 'user')><x-icon name="user" size="16" /> User</label>
                        </div>
                    </fieldset>

                    <div>
                        <label class="label" for="username">Username (NIK)</label>
                        <div class="input-icon">
                            <x-icon name="user" />
                            <input type="text" id="username" name="username" value="{{ old('username') }}" placeholder="Masukkan NIK" autocomplete="username" autofocus required
                                   @error('username') aria-invalid="true" aria-describedby="username-error" @enderror>
                        </div>
                        @error('username')<p id="username-error" class="field-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="label" for="password">Password</label>
                        <div class="input-icon">
                            <x-icon name="key" />
                            <input type="password" id="password" name="password" placeholder="Masukkan password" autocomplete="current-password" required class="pr-10">
                            <button type="button" class="group absolute top-1/2 right-1.5 grid size-7 -translate-y-1/2 cursor-pointer place-items-center rounded-md text-subtle transition-colors hover:bg-surface-3 hover:text-fg"
                                    data-password-toggle="password" aria-pressed="false" aria-label="Tampilkan password">
                                <x-icon name="eye" size="16" class="group-aria-pressed:hidden" />
                                <x-icon name="eye-off" size="16" class="hidden group-aria-pressed:block" />
                            </button>
                        </div>
                    </div>

                    <button class="btn btn-primary btn-lg mt-1 w-full">Masuk <x-icon name="arrow-right" /></button>
                </form>

                @if (app()->environment('local'))
                    <div class="mt-8 rounded-xl border border-dashed border-line-strong bg-surface p-4 text-[13px] text-muted">
                        <p class="flex items-center gap-2 font-medium text-fg-2"><x-icon name="info" size="15" /> Akun demo · password <code class="rounded bg-surface-3 px-1 font-mono text-xs text-fg">password</code></p>
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            @foreach (['SPV001' => 'admin', 'MGR001' => 'admin', 'STF001' => 'user', 'CVE003' => 'user', 'AWO003' => 'user'] as $nik => $role)
                                <button type="button" class="chip cursor-pointer font-mono transition-colors hover:bg-surface-2 hover:text-fg" data-demo-login="{{ $nik }}" data-role="{{ $role }}">
                                    {{ $nik }} <span class="font-sans text-subtle">{{ $role === 'admin' ? 'Admin' : 'User' }}</span>
                                </button>
                            @endforeach
                        </div>
                        <p class="mt-3 text-xs">Username = NIK. Versi ini memakai login lokal sebagai pengganti SSO.</p>
                    </div>
                @endif
            </div>
        </div>
    </main>
</div>
</body>
</html>
