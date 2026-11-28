<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PushNotification;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\ImageUploadService;
use App\Services\PushNotificationService;
use App\Services\SiteSettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PushNotificationController extends Controller
{
    public function index(SiteSettingService $settings, PushNotificationService $pushService): Response
    {
        $keys = $pushService->ensureVapidKeys();

        $widgetConfig = [
            'is_enabled' => $settings->getBool('push_widget', 'is_enabled', true),
            'position' => $settings->get('push_widget', 'position', 'bottom-right'),
            'title' => $settings->get('push_widget', 'title', 'Pembaruan & Pengumuman'),
            'prompt_text' => $settings->get('push_widget', 'prompt_text', 'Aktifkan notifikasi browser untuk mendapatkan info pembaruan fitur, promo paket, dan pengumuman penting secara langsung.'),
            'accent_color' => $settings->get('push_widget', 'accent_color', '#008fff'),
            'vapid_public_key' => $keys['publicKey'] ?? '',
        ];

        $normalizedUsers = User::select('id', 'name', 'email', 'plan', 'avatar_path', 'google_avatar')
            ->orderBy('name')
            ->take(200)
            ->get()
            ->map(fn ($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'plan' => $u->plan,
                'avatar_url' => $u->avatar_url,
            ]);

        return Inertia::render('Admin/PushNotifications', [
            'widgetConfig' => $widgetConfig,
            'notifications' => PushNotification::with(['creator:id,name', 'targetUser:id,name,email'])->latest()->take(30)->get(),
            'stats' => [
                'active_subscribers' => PushSubscription::where('is_active', true)->count(),
                'registered_subscribers' => PushSubscription::where('is_active', true)->whereNotNull('user_id')->count(),
                'guest_subscribers' => PushSubscription::where('is_active', true)->whereNull('user_id')->count(),
                'total_sent' => PushNotification::count(),
            ],
            'users' => $normalizedUsers,
        ]);
    }

    public function searchUsers(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $query = User::select('id', 'name', 'email', 'plan', 'avatar_path', 'google_avatar')
            ->orderBy('name');

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            });
        }

        $users = $query->limit(20)->get()->map(fn ($u) => [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'plan' => $u->plan,
            'avatar_url' => $u->avatar_url,
        ]);

        return response()->json([
            'status' => 'success',
            'users' => $users,
        ]);
    }

    public function updateWidgetSettings(Request $request, SiteSettingService $settings): JsonResponse
    {
        $validated = $request->validate([
            'is_enabled' => 'required|boolean',
            'position' => 'required|in:bottom-right,bottom-left',
            'title' => 'required|string|max:120',
            'prompt_text' => 'required|string|max:400',
            'accent_color' => 'required|string|max:30',
        ]);

        $settings->setGroup('push_widget', [
            'is_enabled' => $validated['is_enabled'] ? '1' : '0',
            'position' => $validated['position'],
            'title' => $validated['title'],
            'prompt_text' => $validated['prompt_text'],
            'accent_color' => $validated['accent_color'],
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Pengaturan widget Push Notifikasi berhasil diperbarui.',
        ]);
    }

    public function regenerateKeys(PushNotificationService $pushService): JsonResponse
    {
        $keys = $pushService->regenerateVapidKeys();

        return response()->json([
            'status' => 'success',
            'message' => 'Kunci VAPID baru berhasil dibuat.',
            'public_key' => $keys['publicKey'],
        ]);
    }

    public function send(
        Request $request,
        PushNotificationService $pushService,
        ImageUploadService $uploader
    ): JsonResponse {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'body' => 'required|string|max:1000',
            'action_url' => 'nullable|string|max:255',
            'icon_url' => 'nullable|string|max:255',
            'icon_file' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'target' => 'required|in:all,registered,pro,starter,specific',
            'target_user_id' => 'required_if:target,specific|nullable|exists:users,id',
        ], [
            'target_user_id.required_if' => 'Pilih pengguna tujuan terlebih dahulu untuk target spesifik.',
        ]);

        $rawUrl = trim((string) ($validated['action_url'] ?? ''));
        if ($rawUrl === '') {
            $normalizedActionUrl = '/';
        } elseif (str_starts_with(strtolower($rawUrl), 'www.')) {
            $normalizedActionUrl = 'https://' . $rawUrl;
        } elseif (!preg_match('/^(https?:\/\/|\/)/i', $rawUrl)) {
            $normalizedActionUrl = '/' . ltrim($rawUrl, '/');
        } else {
            $normalizedActionUrl = $rawUrl;
        }

        $iconUrl = $validated['icon_url'] ?? null;
        if ($request->hasFile('icon_file')) {
            $path = $uploader->storeImage($request->file('icon_file'), 'notifications', 'notif');
            $iconUrl = '/storage/' . $path;
        }

        $notification = PushNotification::create([
            'title' => $validated['title'],
            'body' => $validated['body'],
            'icon_url' => $iconUrl,
            'action_url' => $normalizedActionUrl,
            'target' => $validated['target'],
            'target_user_id' => $validated['target'] === 'specific' ? ($validated['target_user_id'] ?? null) : null,
            'created_by' => $request->user()->id,
        ]);

        $result = $pushService->send($notification);

        return response()->json([
            'status' => 'success',
            'message' => "Notifikasi berhasil dipublikasikan (Web Push terkirim: {$result['sent']}, gagal: {$result['failed']}).",
            'notification' => $notification->fresh(['creator:id,name', 'targetUser:id,name,email']),
            'result' => $result,
        ]);
    }
}
