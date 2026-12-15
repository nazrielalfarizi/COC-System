<!DOCTYPE html>
<html lang="id" class="auth-root">
<head>
    <title>Login · CoC Management</title>
    @include('partials.head')
</head>
<body>
<main class="auth-page">
    <div class="auth-card">
        <header class="flex items-center gap-3.5 border-b border-line pb-6">
            <span class="auth-logo"><x-icon name="plane" size="22" /></span>
            <div class="min-w-0 leading-tight">
                <h1 class="text-[15px] font-bold tracking-tight text-fg">CoC Management</h1>
                <p class="mt-1 text-xs text-muted">PT Dirgantara Indonesia</p>
            </div>
        </header>

        <form method="post" action="{{ url('/login') }}" class="mt-8 flex flex-col gap-6">
            @csrf
            <fieldset class="auth-role">
                <legend class="auth-role-label">Peran akun</legend>
                <div class="role-switch">
                    <label><input type="radio" name="role" value="admin" @checked(old('role', 'admin') === 'admin')><x-icon name="shield-check" size="16" /> Admin</label>
                    <label><input type="radio" name="role" value="user" @checked(old('role') === 'user')><x-icon name="user" size="16" /> User</label>
                </div>
            </fieldset>

            <div>
                <label class="label mb-2 font-semibold" for="username">Username</label>
                <div class="input-icon">
                    <x-icon name="user" class="left-3.5" />
                    <input type="text" id="username" name="username" value="{{ old('username') }}" placeholder="Masukkan username" autocomplete="username" autofocus required class="h-11 pl-10"
                           @error('username') aria-invalid="true" aria-describedby="username-error" @enderror>
                </div>
                @error('username')<p id="username-error" class="field-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="label mb-2 font-semibold" for="password">Password</label>
                <div class="input-icon">
                    <x-icon name="lock" class="left-3.5" />
                    <input type="password" id="password" name="password" placeholder="Masukkan password" autocomplete="current-password" required class="h-11 pr-12 pl-10">
                    <button type="button" class="group absolute top-1/2 right-2 grid size-8 -translate-y-1/2 cursor-pointer place-items-center rounded-md text-subtle transition-colors hover:bg-surface-3 hover:text-fg"
                            data-password-toggle="password" aria-pressed="false" aria-label="Tampilkan password">
                        <x-icon name="eye" size="17" class="group-aria-pressed:hidden" />
                        <x-icon name="eye-off" size="17" class="hidden group-aria-pressed:block" />
                    </button>
                </div>
            </div>

            <button class="btn btn-primary btn-lg h-11 w-full font-semibold">Login <x-icon name="arrow-right" /></button>
        </form>
    </div>

    @if (app()->environment('local'))
        {{-- Bantuan pengembangan: hanya muncul di lingkungan lokal, tertutup secara bawaan --}}
        <details class="auth-demo">
            <summary><x-icon name="info" size="14" /> Akun demo (lokal) <x-icon name="chevron-down" size="14" class="auth-demo-chevron" /></summary>
            <div class="mt-3 flex flex-wrap justify-center gap-1.5">
                @foreach (['SPV001' => 'admin', 'MGR001' => 'admin', 'STF001' => 'user', 'CVE003' => 'user', 'AWO003' => 'user'] as $nik => $role)
                    <button type="button" class="auth-demo-chip" data-demo-login="{{ $nik }}" data-role="{{ $role }}">
                        {{ $nik }} <span class="font-sans text-white/55">{{ $role === 'admin' ? 'Admin' : 'User' }}</span>
                    </button>
                @endforeach
            </div>
            <p class="mt-3">Username = NIK, password <code class="font-mono text-white/85">password</code>. Login lokal ini pengganti sementara SSO.</p>
        </details>
    @endif
</main>
</body>
</html>
