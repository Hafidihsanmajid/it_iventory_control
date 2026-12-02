<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        if ($credentials['username'] !== 'admin' || ! Auth::attempt([
            'email' => 'admin@example.com',
            'password' => $credentials['password'],
        ])) {
            return back()
                ->withErrors(['username' => 'Username atau password yang Anda masukkan salah.'])
                ->onlyInput('username');
        }

        $request->session()->regenerate();
        $request->session()->put('last_activity_at', now()->timestamp);

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse|JsonResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()
                ->json(['logged_out' => true])
                ->header('Clear-Site-Data', '"cookies", "storage", "cache"');
        }

        return redirect()
            ->route('login')
            ->header('Clear-Site-Data', '"cookies", "storage", "cache"');
    }
}
