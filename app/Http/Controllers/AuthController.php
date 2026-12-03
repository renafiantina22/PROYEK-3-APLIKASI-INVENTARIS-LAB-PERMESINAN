<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
        $user = User::where('username', $username)->first();

        if (! $user) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Username atau password tidak sesuai.']);
        }

        if (! $user->isAktif()) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => "Akun {$user->name} sedang berstatus Nonaktif."]);
        }

        if (! Auth::attempt(['username' => $username, 'password' => $credentials['password']], $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Username atau password tidak sesuai.']);
        }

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
