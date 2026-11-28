<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EmailVerificationOtpController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard'));
        }

        if (empty($user->email_otp) || ($user->email_otp_expires_at && $user->email_otp_expires_at->isPast())) {
            $user->sendEmailVerificationOtp();
        }

        $email = $user->email;
        $parts = explode('@', $email);
        $namePart = $parts[0];
        $domainPart = $parts[1] ?? 'vibecoder.id';
        $maskedName = strlen($namePart) > 2
            ? substr($namePart, 0, 1) . str_repeat('*', strlen($namePart) - 2) . substr($namePart, -1)
            : substr($namePart, 0, 1) . '***';
        $maskedEmail = $maskedName . '@' . $domainPart;

        return Inertia::render('Auth/VerifyEmailOtp', [
            'maskedEmail' => $maskedEmail,
            'devOtp' => config('app.env') !== 'production' ? $user->email_otp : null,
            'status' => session('status'),
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate([
            'otp' => 'required|string|size:6',
        ], [
            'otp.required' => 'Kode OTP verifikasi wajib diisi.',
            'otp.size' => 'Kode OTP harus terdiri dari 6 digit angka.',
        ]);

        $user = $request->user();

        if ($user->verifyEmailOtp($request->otp)) {
            $targetUrl = $user->isAdmin() ? '/admin/dashboard' : '/dashboard';
            return redirect($targetUrl)->with('message', 'Alamat email Anda berhasil diverifikasi secara penuh.');
        }

        return back()->withErrors([
            'otp' => 'Kode OTP tidak valid atau masa berlakunya telah berakhir. Silakan minta kode baru.',
        ]);
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard'));
        }

        $user->sendEmailVerificationOtp();

        return back()->with('status', 'Kode OTP baru telah berhasil dikirimkan ke alamat email Anda.');
    }
}

