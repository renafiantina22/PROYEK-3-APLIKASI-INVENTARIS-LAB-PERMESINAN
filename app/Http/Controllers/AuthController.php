<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi terlebih dahulu.',
            'password.required' => 'Password wajib diisi terlebih dahulu.',
        ]);

        $username = strtolower(trim($credentials['username']));
        $throttleKey = 'login:' . Str::transliterate($username . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('username'))
                ->withErrors([
                    'username' => "Terlalu banyak percobaan login gagal. Silakan coba lagi dalam {$seconds} detik.",
                ]);
        }

        $user = User::where('username', $username)->first();

        if (! $user || ! Hash::check($credentials['password'], (string) $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Username atau password tidak sesuai.']);
        }

        if (! $user->isAktif()) {
            RateLimiter::clear($throttleKey);

            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => "Akun {$user->name} sedang berstatus Nonaktif."]);
        }

        if (! $user->hasRole(['admin', 'plp_teknisi', 'kalab', 'kajur', 'peminjam'])) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Peran akun belum valid. Silakan hubungi Admin.']);
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))
            ->with('success', "Masuk sebagai {$user->name}");
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('status', 'Berhasil keluar dari sistem.');
    }
}
