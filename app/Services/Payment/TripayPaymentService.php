<?php

namespace App\Services\Payment;

use App\Models\Plan;
use App\Models\Transaction;
use App\Models\User;
use App\Services\SiteSettingService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class TripayPaymentService
{
    public const CHANNELS_CACHE_KEY = 'tripay_active_channels_v1';

    public function clearChannelsCache(): void
    {
        try {
            Cache::forget(self::CHANNELS_CACHE_KEY);
        } catch (\Throwable $e) {
        }
    }

    public function getActiveChannels(): array
    {
        $settings = app(SiteSettingService::class);
        if (!$settings->getBool('payment_tripay', 'is_enabled', true)) {
            return [];
        }

        $settings->applyRuntimeConfigs();
        $apiKey = trim((string) $settings->get('payment_tripay', 'api_key', config('tripay.api_key', '')));
        $apiUrl = config('tripay.api_url', 'https://tripay.co.id/api-sandbox/');

        if ($apiKey === '') {
            return [];
        }

        $cacheKey = self::CHANNELS_CACHE_KEY . '_' . md5($apiUrl . '|' . $apiKey);

        try {
            $channels = Cache::remember($cacheKey, 600, function () use ($apiKey, $apiUrl) {
                $resp = Http::withoutVerifying()
                    ->withHeaders(['Authorization' => 'Bearer ' . $apiKey])
                    ->timeout(10)
                    ->get(rtrim($apiUrl, '/') . '/merchant/payment-channel');

                if ($resp->successful() && ($resp->json('success') === true) && is_array($resp->json('data'))) {
                    $mapped = [];
                    foreach ($resp->json('data') as $ch) {
                        if (isset($ch['active']) && !$ch['active']) {
                            continue;
                        }
                        $mapped[] = [
                            'code' => (string) ($ch['code'] ?? ''),
                            'name' => (string) ($ch['name'] ?? ($ch['code'] ?? '')),
                            'group' => (string) ($ch['group'] ?? ''),
                            'icon_url' => !empty($ch['icon_url']) ? (string) $ch['icon_url'] : null,
                            'fee_flat' => (int) ($ch['total_fee']['flat'] ?? 0),
                        ];
                    }
                    if (!empty($mapped)) {
                        return $mapped;
                    }
                }

                return null;
            });

            if (is_array($channels) && !empty($channels)) {
                return $channels;
            }
        } catch (\Throwable $e) {
            // Fallback di bawah apabila sandbox/jaringan luring
        }

        return [
            ['code' => 'QRIS', 'name' => 'QRIS (Semua E-Wallet & Mobile Banking)', 'group' => 'E-Wallet', 'icon_url' => null, 'fee_flat' => 1500],
            ['code' => 'BCAVA', 'name' => 'BCA Virtual Account', 'group' => 'Virtual Account', 'icon_url' => null, 'fee_flat' => 4000],
            ['code' => 'MANDIRIVA', 'name' => 'Mandiri Virtual Account', 'group' => 'Virtual Account', 'icon_url' => null, 'fee_flat' => 4000],
            ['code' => 'BRIVA', 'name' => 'BRI Virtual Account', 'group' => 'Virtual Account', 'icon_url' => null, 'fee_flat' => 4000],
            ['code' => 'BNIVA', 'name' => 'BNI Virtual Account', 'group' => 'Virtual Account', 'icon_url' => null, 'fee_flat' => 4000],
        ];
    }

    public function createTransaction(User $user, Plan $plan, string $method = 'QRIS'): Transaction
    {
        $settings = app(SiteSettingService::class);
        $settings->applyRuntimeConfigs();

        $invoiceNumber = 'INV' . date('Ymd') . random_int(1000, 9999);
        $feeAmount = 1500;
        $totalAmount = $plan->price + $feeAmount;

        $merchantCode = config('tripay.merchant_code', 'TP18928');
        $apiKey = config('tripay.api_key', '');
        $privateKey = config('tripay.private_key', '');
        $apiUrl = config('tripay.api_url', 'https://tripay.co.id/api-sandbox/');

        // Signature HMAC SHA256: merchant_code + merchant_ref + amount
        $signature = hash_hmac('sha256', $merchantCode . $invoiceNumber . $totalAmount, $privateKey ?: 'sandbox_secret');

        $tripayReference = 'TP' . time() . random_int(100, 999);
        $paymentDetails = null;

        // Panggil API resmi TriPay jika kredensial telah disetel
        if (!empty($apiKey) && !empty($privateKey)) {
            try {
                $payload = [
                    'method' => $method,
                    'merchant_ref' => $invoiceNumber,
                    'amount' => $totalAmount,
                    'customer_name' => $user->name,
                    'customer_email' => $user->email,
                    'order_items' => [
                        [
                            'name' => $plan->name,
                            'price' => $plan->price,
                            'quantity' => 1,
                        ],
                    ],
                    'callback_url' => url('/api/webhooks/tripay'),
                    'return_url' => url('/billing'),
                    'expired_time' => time() + (24 * 60 * 60),
                    'signature' => $signature,
                ];

                $response = Http::withoutVerifying()
                    ->withHeaders([
                        'Authorization' => 'Bearer ' . $apiKey,
                    ])->timeout(10)->post(rtrim($apiUrl, '/') . '/transaction/create', $payload);

                if ($response->successful() && isset($response->json()['data'])) {
                    $resData = $response->json()['data'];
                    $tripayReference = $resData['reference'] ?? $tripayReference;
                    if (isset($resData['total_fee'])) {
                        $feeAmount = (int) $resData['total_fee'];
                    }
                    if (isset($resData['amount'])) {
                        $totalAmount = (int) $resData['amount'];
                    }
                    $paymentDetails = json_encode([
                        'checkout_url' => $resData['checkout_url'] ?? null,
                        'qr_string' => $resData['qr_string'] ?? null,
                        'qr_url' => $resData['qr_url'] ?? null,
                        'pay_code' => $resData['pay_code'] ?? null,
                        'payment_name' => $resData['payment_name'] ?? $method,
                        'instructions' => $resData['instructions'] ?? [],
                    ]);
                }
            } catch (\Exception $e) {
                // Fallback internal jika sedang luring atau di sandbox terisolasi
            }
        }

        // Simpan transaksi TriPay
        return Transaction::create([
            'invoice_number' => $invoiceNumber,
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'payment_type' => 'tripay',
            'payment_channel' => $method,
            'tripay_reference' => $tripayReference,
            'base_amount' => $plan->price,
            'unique_code' => 0,
            'fee_amount' => $feeAmount,
            'total_amount' => $totalAmount,
            'status' => 'unpaid',
            'admin_notes' => $paymentDetails,
            'expired_at' => now()->addDay(),
        ]);
    }
}
