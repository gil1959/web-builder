<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ProfileOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $otp,
        public string $action = 'email'
    ) {}

    public function envelope(): Envelope
    {
        $label = $this->action === 'password' ? 'Perubahan Kata Sandi' : 'Perubahan Alamat Email';

        return new Envelope(
            subject: "Kode OTP Konfirmasi {$label}",
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: $this->buildHtml(),
        );
    }

    protected function buildHtml(): string
    {
        $actionLabel = $this->action === 'password' ? 'perubahan kata sandi akun' : 'perubahan alamat email akun';

        return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kode OTP Keamanan Akun</title>
</head>
<body style="margin: 0; padding: 0; background-color: #0b1120; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #f8fafc;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #0b1120; padding: 40px 20px;">
        <tr>
            <td align="center">
                <table width="100%" style="max-width: 560px; background-color: #1e293b; border-radius: 12px; border: 1px solid #334155; overflow: hidden; text-align: left;">
                    <tr>
                        <td style="background-color: #008fff; padding: 24px 32px;">
                            <h1 style="margin: 0; font-size: 20px; font-weight: 800; color: #ffffff; text-transform: uppercase;">
                                Konfirmasi Keamanan Akun
                            </h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 32px;">
                            <h2 style="margin: 0 0 12px 0; font-size: 18px; font-weight: 700; color: #ffffff;">
                                Halo {$this->user->name},
                            </h2>
                            <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #cbd5e1;">
                                Anda mengajukan permintaan <strong>{$actionLabel}</strong>. Masukkan kode OTP 6 digit di bawah ini untuk menyelesaikan proses verifikasi:
                            </p>
                            <div style="background-color: #0f172a; border: 1px solid #334155; border-radius: 8px; padding: 20px; text-align: center; margin: 24px 0;">
                                <span style="font-family: 'Courier New', monospace; font-size: 36px; font-weight: 800; letter-spacing: 8px; color: #ffe400;">
                                    {$this->otp}
                                </span>
                            </div>
                            <p style="margin: 0; font-size: 13px; line-height: 1.6; color: #94a3b8;">
                                Kode OTP berlaku selama 15 menit. Setelah konfirmasi berhasil, sesi Anda akan diminta masuk kembali demi keamanan akun.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
    }
}
