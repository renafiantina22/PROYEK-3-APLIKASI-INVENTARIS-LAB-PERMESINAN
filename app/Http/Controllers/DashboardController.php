<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user()->load(['peran', 'peminjam']);

        if ($user->hasRole('peminjam')) {
            return redirect()->route('peminjam.portal');
        }

        return view('dashboard.index', [
            'user' => $user,
        ]);
    }
}
