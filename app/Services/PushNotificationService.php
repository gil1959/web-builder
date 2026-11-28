<?php

namespace App\Services;

use App\Models\PushNotification;
use App\Models\PushSubscription;
use App\Models\User;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\VAPID;
use Minishlink\WebPush\WebPush;

class PushNotificationService
{
    public function __construct(
        protected SiteSettingService $settings
    ) {}

    public function ensureVapidKeys(): array
    {
        $publicKey = $this->settings->get('push_widget', 'vapid_public_key', '');
        $privateKey = $this->settings->get('push_widget', 'vapid_private_key', '');

        if (!empty($publicKey) && !empty($privateKey)) {
            return [
                'publicKey' => $publicKey,
                'privateKey' => $privateKey,
            ];
        }

        return $this->regenerateVapidKeys();
    }

    public function regenerateVapidKeys(): array
    {
        try {
            $keys = VAPID::createVapidKeys();
        } catch (\Throwable $e) {
            $keys = $this->createVapidKeysWithConfigFallback();
        }

        $this->settings->setGroup('push_widget', [
            'vapid_public_key' => $keys['publicKey'],
            'vapid_private_key' => $keys['privateKey'],
        ]);

        return $keys;
    }

    protected function createVapidKeysWithConfigFallback(): array
    {
        $candidates = array_filter([
            getenv('OPENSSL_CONF') ?: null,
            dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'openssl.cnf',
            dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'openssl.cnf',
            '/etc/ssl/openssl.cnf',
        ]);

        foreach ($candidates as $cnf) {
            if (!is_file($cnf)) {
                continue;
            }

            $key = @openssl_pkey_new([
                'curve_name' => 'prime256v1',
                'private_key_type' => OPENSSL_KEYTYPE_EC,
                'config' => $cnf,
            ]);

            if ($key !== false) {
                $details = openssl_pkey_get_details($key);
                if (!empty($details['ec']['x']) && !empty($details['ec']['y']) && !empty($details['ec']['d'])) {
                    $b64url = static fn (string $bin): string => rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
                    $pub = "\x04"
                        . str_pad($details['ec']['x'], 32, "\0", STR_PAD_LEFT)
                        . str_pad($details['ec']['y'], 32, "\0", STR_PAD_LEFT);
                    $priv = str_pad($details['ec']['d'], 32, "\0", STR_PAD_LEFT);

                    return [
                        'publicKey' => $b64url($pub),
                        'privateKey' => $b64url($priv),
                    ];
                }
            }
        }

        throw new \RuntimeException('Gagal membuat kunci VAPID OpenSSL P-256 pada server ini.');
    }

    public function send(PushNotification $notification): array
    {
        $keys = $this->ensureVapidKeys();
        $query = PushSubscription::where('is_active', true);

        if ($notification->target === 'registered') {
            $query->whereNotNull('user_id');
        } elseif ($notification->target === 'pro') {
            $proIds = User::where('plan', 'pro')->pluck('id');
            $query->whereIn('user_id', $proIds);
        } elseif ($notification->target === 'starter') {
            $starterIds = User::where('plan', 'starter')->pluck('id');
            $query->whereIn('user_id', $starterIds);
        } elseif ($notification->target === 'specific' && $notification->target_user_id) {
            $query->where('user_id', $notification->target_user_id);
        }

        $subscriptions = $query->get();

        if ($subscriptions->isEmpty()) {
            $notification->update([
                'sent_count' => 0,
                'failed_count' => 0,
                'sent_at' => now(),
            ]);

            return [
                'sent' => 0,
                'failed' => 0,
                'note' => 'Notifikasi tersimpan di widget in-app. Belum ada browser subscriber Web Push aktif.',
            ];
        }

        $sent = 0;
        $failed = 0;

        try {
            $auth = [
                'VAPID' => [
                    'subject' => url('/'),
                    'publicKey' => $keys['publicKey'],
                    'privateKey' => $keys['privateKey'],
                ],
            ];

            $webPush = new WebPush($auth, [], new \GuzzleHttp\Client(['timeout' => 5, 'verify' => false]));
            $payload = json_encode([
                'id' => $notification->id,
                'title' => $notification->title,
                'body' => $notification->body,
                'icon' => $notification->icon_url ?: $this->settings->resolveAssetUrl($this->settings->get('identity', 'favicon_path', '')),
                'url' => $notification->action_url ?: '/',
            ], JSON_UNESCAPED_UNICODE);

            $subMap = [];
            foreach ($subscriptions as $sub) {
                if (empty($sub->endpoint) || empty($sub->public_key) || empty($sub->auth_token)) {
                    continue;
                }
                $subObj = Subscription::create([
                    'endpoint' => $sub->endpoint,
                    'publicKey' => $sub->public_key,
                    'authToken' => $sub->auth_token,
                    'contentEncoding' => $sub->content_encoding ?: 'aes128gcm',
                ]);
                $subMap[$sub->endpoint] = $sub;
                $webPush->queueNotification($subObj, $payload);
            }

            foreach ($webPush->flush() as $report) {
                $endpoint = $report->getRequest()->getUri()->__toString();
                if ($report->isSuccess()) {
                    $sent++;
                } else {
                    $failed++;
                    if ($report->isSubscriptionExpired() && isset($subMap[$endpoint])) {
                        $subMap[$endpoint]->update(['is_active' => false]);
                    }
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Web Push error: ' . $e->getMessage());
            $failed = max($failed, $subscriptions->count() - $sent);
        }

        $notification->update([
            'sent_count' => $sent,
            'failed_count' => $failed,
            'sent_at' => now(),
        ]);

        return [
            'sent' => $sent,
            'failed' => $failed,
        ];
    }
}
