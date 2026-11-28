<?php

namespace App\Http\Controllers;

use App\Models\PushNotification;
use App\Models\PushSubscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PushSubscriptionController extends Controller
{
    public function subscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => 'required|string|max:2000',
            'keys' => 'nullable|array',
            'keys.p256dh' => 'nullable|string',
            'keys.auth' => 'nullable|string',
            'contentEncoding' => 'nullable|string|max:30',
        ]);

        $hash = hash('sha256', $validated['endpoint']);

        $sub = PushSubscription::updateOrCreate(
            ['endpoint_hash' => $hash],
            [
                'user_id' => $request->user()?->id,
                'endpoint' => $validated['endpoint'],
                'public_key' => $validated['keys']['p256dh'] ?? null,
                'auth_token' => $validated['keys']['auth'] ?? null,
                'content_encoding' => $validated['contentEncoding'] ?? 'aes128gcm',
                'user_agent' => substr((string) $request->userAgent(), 0, 490),
                'is_active' => true,
            ]
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Perangkat berhasil berlangganan notifikasi push.',
            'subscription_id' => $sub->id,
        ]);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => 'required|string|max:2000',
        ]);

        $hash = hash('sha256', $validated['endpoint']);
        PushSubscription::where('endpoint_hash', $hash)->update(['is_active' => false]);

        return response()->json([
            'status' => 'success',
            'message' => 'Langganan notifikasi push berhasil dinonaktifkan.',
        ]);
    }

    public function feed(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = PushNotification::query()->latest();

        if (!$user) {
            $query->where('target', 'all');
        } else {
            $query->where(function ($q) use ($user) {
                $q->whereIn('target', ['all', 'registered'])
                  ->orWhere(function ($q2) use ($user) {
                      $q2->where('target', 'pro')->whereRaw('? = ?', [$user->plan, 'pro']);
                  })
                  ->orWhere(function ($q3) use ($user) {
                      $q3->where('target', 'starter')->whereRaw('? = ?', [$user->plan, 'starter']);
                  })
                  ->orWhere(function ($q4) use ($user) {
                      $q4->where('target', 'specific')->where('target_user_id', $user->id);
                  });
            });
        }

        $items = $query->take(10)->get(['id', 'title', 'body', 'icon_url', 'action_url', 'sent_at', 'created_at']);

        return response()->json([
            'status' => 'success',
            'notifications' => $items,
        ]);
    }
}
