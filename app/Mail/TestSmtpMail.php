<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TestSmtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $testedAt
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Uji Koneksi Server Email SMTP Berhasil VibeCoder AI',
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
    <title>Uji Koneksi SMTP Berhasil</title>
</head>
<body style="margin: 0; padding: 0; background-color: #0b1120; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #f8fafc;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #0b1120; padding: 40px 20px;">
        <tr>
            <td align="center">
                <table width="100%" max-width="560px" style="max-width: 560px; background-color: #1e293b; border-radius: 12px; border: 1px solid #334155; overflow: hidden; text-align: left;">
                    <tr>
                        <td style="background-color: #059669; padding: 24px 32px;">
                            <h1 style="margin: 0; font-size: 20px; font-weight: 800; color: #ffffff; letter-spacing: 1px; text-transform: uppercase;">
                                VIBECODER AI
                            </h1>
                            <p style="margin: 4px 0 0 0; font-size: 12px; color: #e2e8f0;">
                                Konfirmasi Uji Koneksi Protokol SMTP
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 32px;">
                            <h2 style="margin: 0 0 12px 0; font-size: 18px; font-weight: 700; color: #ffffff;">
                                Koneksi Server Email Berhasil
                            </h2>
                            <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #cbd5e1;">
                                Pesan ini mengonfirmasi bahwa konfigurasi server pengiriman email SMTP platform VibeCoder AI Anda telah tersambung dan berfungsi secara normal.
                            </p>

                            <div style="background-color: #0f172a; border: 1px solid #334155; border-radius: 8px; padding: 16px; margin: 20px 0;">
                                <p style="margin: 0 0 8px 0; font-size: 12px; color: #94a3b8;">
                                    <strong>Status Pengiriman:</strong> <span style="color: #34d399;">Sukses Terkirim</span>
                                </p>
                                <p style="margin: 0; font-size: 12px; color: #94a3b8;">
                                    <strong>Waktu Eksekusi:</strong> {$this->testedAt}
                                </p>
                            </div>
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

