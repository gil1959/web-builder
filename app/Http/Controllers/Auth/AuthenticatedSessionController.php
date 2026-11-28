<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;

use App\Services\PageConfigService;

class AuthenticatedSessionController extends Controller
{
    public function create(PageConfigService $pageConfig): Response
    {
        return Inertia::render('Auth/Login', [
            'pageConfig' => $pageConfig->getPageConfig('login'),
            'customSections' => $pageConfig->getVisibleSections('login'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Pastikan akun sebelumnya dikeluarkan jika peramban masih menyimpan sesi login lama
        if (Auth::check()) {
            Auth::guard('web')->logout();
        }

        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            $request->session()->forget('url.intended');

            /** @var \App\Models\User $user */
            $user = Auth::user();

            if ($user && $user->isAdmin()) {
                return redirect()->route('admin.dashboard');
            }

            return redirect()->route('dashboard');
        }

        return back()->withErrors([
            'email' => 'Kombinasi email dan kata sandi tidak cocok dengan data kami.',
        ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}

