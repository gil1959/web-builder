<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VerifyEmailOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $otp
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Kode Verifikasi Alamat Email VibeCoder AI',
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
        return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kode Verifikasi VibeCoder AI</title>
</head>
<body style="margin: 0; padding: 0; background-color: #0b1120; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #f8fafc;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #0b1120; padding: 40px 20px;">
        <tr>
            <td align="center">
                <table width="100%" max-width="560px" style="max-width: 560px; background-color: #1e293b; border-radius: 12px; border: 1px solid #334155; overflow: hidden; text-align: left;">
                    <tr>
                        <td style="background-color: #0052cc; padding: 24px 32px;">
                            <h1 style="margin: 0; font-size: 20px; font-weight: 800; color: #ffffff; letter-spacing: 1px; text-transform: uppercase;">
                                VIBECODER AI
                            </h1>
                            <p style="margin: 4px 0 0 0; font-size: 12px; color: #e2e8f0;">
                                Platform Pembangun Aplikasi Web Cerdas
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 32px;">
                            <h2 style="margin: 0 0 12px 0; font-size: 18px; font-weight: 700; color: #ffffff;">
                                Halo {$this->user->name},
                            </h2>
                            <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #cbd5e1;">
                                Terima kasih telah mendaftarkan akun pada platform VibeCoder AI. Silakan gunakan 6 digit kode sandi sekali pakai (OTP) di bawah ini untuk memverifikasi kepemilikan alamat email Anda:
                            </p>

                            <div style="background-color: #0f172a; border: 1px solid #334155; border-radius: 8px; padding: 20px; text-align: center; margin: 28px 0;">
                                <span style="font-family: 'Courier New', monospace; font-size: 36px; font-weight: 800; letter-spacing: 8px; color: #ffd600;">
                                    {$this->otp}
                                </span>
                            </div>

                            <p style="margin: 0 0 16px 0; font-size: 13px; line-height: 1.6; color: #94a3b8;">
                                Kode verifikasi ini berlaku selama 15 menit ke depan. Demi keamanan akun Anda, jangan berikan kode ini kepada pihak mana pun.
                            </p>
                            <p style="margin: 0; font-size: 13px; line-height: 1.6; color: #94a3b8;">
                                Jika Anda tidak merasa melakukan pendaftaran akun pada sistem kami, silakan abaikan email pemberitahuan ini.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color: #0f172a; padding: 20px 32px; border-top: 1px solid #334155; text-align: center;">
                            <p style="margin: 0; font-size: 11px; color: #64748b;">
                                Hak Cipta 2026 VibeCoder AI Platform. Seluruh hak dilindungi undang undang.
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

