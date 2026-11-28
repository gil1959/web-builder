<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\TestSmtpMail;
use App\Services\SiteSettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class SmtpSettingsController extends Controller
{
    public function index(SiteSettingService $settings): Response
    {
        $smtpConfig = [
            'mailer' => $settings->get('integration_smtp', 'mailer', config('mail.default', 'smtp')),
            'host' => $settings->get('integration_smtp', 'host', config('mail.mailers.smtp.host', env('MAIL_HOST', '127.0.0.1'))),
            'port' => $settings->getInt('integration_smtp', 'port', (int) config('mail.mailers.smtp.port', env('MAIL_PORT', 2525))),
            'username' => $settings->get('integration_smtp', 'username', config('mail.mailers.smtp.username', env('MAIL_USERNAME', ''))),
            'password' => $settings->get('integration_smtp', 'password', config('mail.mailers.smtp.password', env('MAIL_PASSWORD', ''))) ? '••••••••' : '',
            'encryption' => $settings->get('integration_smtp', 'encryption', config('mail.mailers.smtp.encryption', env('MAIL_ENCRYPTION', 'tls')) ?: 'none'),
            'from_address' => $settings->get('integration_smtp', 'from_address', config('mail.from.address', env('MAIL_FROM_ADDRESS', 'noreply@vibecoder.my.id'))),
            'from_name' => $settings->get('integration_smtp', 'from_name', config('mail.from.name', env('MAIL_FROM_NAME', 'VibeCoder AI'))),
        ];

        return Inertia::render('Admin/Smtp', [
            'smtpConfig' => $smtpConfig,
        ]);
    }

    public function update(Request $request, SiteSettingService $settings): JsonResponse
    {
        $validated = $request->validate([
            'mailer' => 'required|in:smtp,log',
            'host' => 'required|string|max:255',
            'port' => 'required|integer|min:1|max:65535',
            'username' => 'nullable|string|max:255',
            'password' => 'nullable|string|max:255',
            'encryption' => 'nullable|in:tls,ssl,none',
            'from_address' => 'required|email|max:255',
            'from_name' => 'required|string|max:100',
        ]);

        $payload = [
            'mailer' => $validated['mailer'],
            'host' => $validated['host'],
            'port' => (string) $validated['port'],
            'username' => $validated['username'] ?? '',
            'encryption' => $validated['encryption'] ?? 'tls',
            'from_address' => $validated['from_address'],
            'from_name' => $validated['from_name'],
        ];

        if (!empty($validated['password']) && $validated['password'] !== '••••••••') {
            $payload['password'] = $validated['password'];
        }

        $settings->setGroup('integration_smtp', $payload);
        $settings->applyRuntimeConfigs();

        return response()->json([
            'status' => 'success',
            'message' => 'Konfigurasi server email SMTP berhasil diperbarui.',
        ]);
    }

    public function testConnection(Request $request, SiteSettingService $settings): JsonResponse
    {
        $validated = $request->validate([
            'recipient' => 'required|email|max:255',
        ], [
            'recipient.required' => 'Alamat email penerima uji coba wajib diisi.',
            'recipient.email' => 'Format alamat email penerima tidak valid.',
        ]);

        $settings->applyRuntimeConfigs();
        try {
            Mail::purge('smtp');
        } catch (\Throwable $e) {
        }

        try {
            Mail::to($validated['recipient'])->send(new TestSmtpMail(now()->format('d M Y H:i:s T')));

            return response()->json([
                'status' => 'success',
                'message' => "Email uji coba berhasil dikirimkan ke {$validated['recipient']}.",
            ]);
        } catch (\Throwable $e) {
            $err = $e->getMessage();
            $host = strtolower((string) config('mail.mailers.smtp.host', ''));
            if (str_contains($host, 'gmail') && (str_contains($err, '535') || stripos($err, 'Username and Password') !== false || stripos($err, 'BadCredentials') !== false)) {
                $err .= ' (Catatan Gmail: pastikan menggunakan App Password 16 karakter dari keamanan akun Google, bukan password login biasa).';
            }

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengirim email uji coba: ' . $err,
            ], 500);
        }
    }
}
