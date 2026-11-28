<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\User;
use App\Services\SiteSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GoogleAuthController extends Controller
{
    public function redirect(Request $request, SiteSettingService $settings): RedirectResponse
    {
        $isEnabled = $settings->getBool('integration_google', 'is_enabled', false);
        $clientId = trim((string) $settings->get('integration_google', 'client_id', ''), " \t\n\r\0\x0B\"'");
        $clientSecret = trim((string) $settings->get('integration_google', 'client_secret', ''), " \t\n\r\0\x0B\"'");

        if (!$isEnabled || empty($clientId) || empty($clientSecret)) {
            return redirect()->route('login')->with('error', 'Login menggunakan Google belum diaktifkan atau kredensial belum dilengkapi.');
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => url('/auth/google/callback'),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'access_type' => 'online',
            'prompt' => 'select_account',
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . $query);
    }

    public function callback(Request $request, SiteSettingService $settings): RedirectResponse
    {
        $isEnabled = $settings->getBool('integration_google', 'is_enabled', false);
        $clientId = trim((string) $settings->get('integration_google', 'client_id', ''), " \t\n\r\0\x0B\"'");
        $clientSecret = trim((string) $settings->get('integration_google', 'client_secret', ''), " \t\n\r\0\x0B\"'");

        if (!$isEnabled || empty($clientId) || empty($clientSecret)) {
            return redirect()->route('login')->with('error', 'Integrasi Google Login sedang tidak aktif.');
        }

        if ($request->has('error')) {
            return redirect()->route('login')->with('error', 'Autentikasi Google dibatalkan: ' . $request->query('error'));
        }

        $expectedState = $request->session()->pull('google_oauth_state');
        $incomingState = $request->query('state');
        if (!$expectedState || !$incomingState || !hash_equals($expectedState, $incomingState)) {
            return redirect()->route('login')->with('error', 'Sesi OAuth Google tidak valid atau telah kedaluwarsa.');
        }

        $code = $request->query('code');
        if (!$code) {
            return redirect()->route('login')->with('error', 'Kode otorisasi Google tidak ditemukan.');
        }

        try {
            $tokenResp = Http::withoutVerifying()
                ->asForm()
                ->timeout(15)
                ->post('https://oauth2.googleapis.com/token', [
                    'code' => $code,
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                    'redirect_uri' => url('/auth/google/callback'),
                    'grant_type' => 'authorization_code',
                ]);

            if (!$tokenResp->successful() || empty($tokenResp->json('access_token'))) {
                $errDesc = $tokenResp->json('error_description') ?? $tokenResp->json('error') ?? ('HTTP ' . $tokenResp->status());
                \Illuminate\Support\Facades\Log::warning('Google OAuth token exchange failed', [
                    'status' => $tokenResp->status(),
                    'body' => substr($tokenResp->body(), 0, 500),
                ]);
                return redirect()->route('login')->with('error', 'Gagal menukar kode otorisasi Google: ' . $errDesc);
            }

            $accessToken = $tokenResp->json('access_token');

            $userResp = Http::withoutVerifying()
                ->withToken($accessToken)
                ->timeout(15)
                ->get('https://www.googleapis.com/oauth2/v2/userinfo');

            if (!$userResp->successful() || empty($userResp->json('email'))) {
                \Illuminate\Support\Facades\Log::warning('Google OAuth userinfo failed', [
                    'status' => $userResp->status(),
                    'body' => substr($userResp->body(), 0, 500),
                ]);
                return redirect()->route('login')->with('error', 'Gagal mengambil data profil akun Google.');
            }

            $googleUser = $userResp->json();
            $email = strtolower(trim((string) $googleUser['email']));
            $googleId = (string) ($googleUser['id'] ?? '');
            $name = trim((string) ($googleUser['name'] ?? explode('@', $email)[0]));
            $picture = $googleUser['picture'] ?? null;

            $user = User::where('google_id', $googleId)
                ->orWhere('email', $email)
                ->first();

            if ($user) {
                $user->update([
                    'google_id' => $googleId ?: $user->google_id,
                    'google_avatar' => $picture ?: $user->google_avatar,
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ]);
            } else {
                $starterPlan = Plan::where('slug', 'starter_lifetime')->first()
                    ?? Plan::where('price', 0)->first();
                $initialCredits = (int) ($starterPlan?->ai_credits_bonus ?: 50000);

                $user = User::create([
                    'name' => $name,
                    'email' => $email,
                    'password' => Hash::make(Str::random(32)),
                    'role' => 'user',
                    'plan' => 'starter',
                    'plan_id' => $starterPlan?->id,
                    'ai_credits' => $initialCredits,
                    'max_ai_credits' => $initialCredits,
                    'google_id' => $googleId,
                    'google_avatar' => $picture,
                    'email_verified_at' => now(),
                ]);
            }

            Auth::login($user, true);
            $request->session()->regenerate();

            if ($user->isAdmin()) {
                return redirect()->route('admin.dashboard');
            }

            return redirect()->route('dashboard')->with('message', "Berhasil masuk menggunakan akun Google ({$user->email}).");
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Google OAuth exception: ' . $e->getMessage());
            return redirect()->route('login')->with('error', 'Terjadi kendala saat autentikasi Google: ' . $e->getMessage());
        }
    }
}
