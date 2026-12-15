<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * FR-01. Versi pertama memakai login lokal (NIK + password ter-hash, NFR-01) sebagai pengganti SSO.
 * Peran TIDAK dipilih di form login; peran dibaca dari data role (TM_Pengguna).
 * Saat detail SSO PTDI tersedia (butir 30), ganti method login() dengan callback SSO
 * (mis. Laravel Socialite untuk OIDC/Azure AD, atau aacotroneo/laravel-saml2 untuk SAML)
 * yang mencocokkan sso_id/NIK ke tabel users lalu memanggil Auth::login($user).
 */
class AuthController extends Controller
{
    public function show()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $cred = $request->validate([
            'role' => 'required|in:admin,user',
            'username' => 'required|string',
            'password' => 'required|string',
        ], [], ['username' => 'username']);

        if (! Auth::attempt(['nik' => $cred['username'], 'password' => $cred['password'], 'is_active' => true])) {
            return back()->withErrors(['username' => 'Username atau password tidak valid, atau akun tidak aktif.'])->onlyInput('username', 'role');
        }
        // Pilihan peran hanya penyaring: hak akses tetap dibaca dari data role (FR-01)
        if (Auth::user()->role !== $cred['role']) {
            $actual = Auth::user()->isAdmin() ? 'Admin' : 'User';
            Auth::logout();
            return back()->withErrors(['username' => "Akun ini terdaftar sebagai {$actual}. Pilih peran {$actual}."])->onlyInput('username', 'role');
        }
        $request->session()->regenerate();
        ActivityLog::record('auth.login', Auth::user()->name.' masuk ke sistem');
        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
