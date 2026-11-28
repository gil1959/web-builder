<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PasswordResetLinkController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/ForgotPassword');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.exists' => 'Alamat email tidak ditemukan dalam pangkalan data kami.',
        ]);

        $otp = (string) random_int(100000, 999999);
        $user = User::where('email', $request->email)->first();

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $request->email],
            [
                'token' => $otp,
                'created_at' => now(),
            ]
        );

        try {
            \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\ResetPasswordOtpMail($user, $otp));
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning("Gagal mengirim email OTP reset kata sandi ke {$user->email}: " . $e->getMessage());
        }

        return redirect()->route('password.reset', [
            'email' => $user->email,
            'token' => $otp,
        ])->with('status', 'Kode OTP 6 digit pemulihan kata sandi telah dikirimkan ke alamat email Anda.');
    }
}

