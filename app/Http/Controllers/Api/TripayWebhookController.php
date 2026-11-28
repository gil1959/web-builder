<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\SiteSettingService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TripayWebhookController extends Controller
{
    public function handle(Request $request, SiteSettingService $settings): JsonResponse
    {
        $settings->applyRuntimeConfigs();

        $callbackSignature = $request->server('HTTP_X_CALLBACK_SIGNATURE');
        $json = $request->getContent();

        $privateKey = $settings->get('payment_tripay', 'private_key', config('tripay.private_key'));
        $signature = hash_hmac('sha256', $json, (string) $privateKey);

        if (!empty($privateKey) && $callbackSignature !== $signature) {
            return response()->json(['success' => false, 'message' => 'Invalid signature'], 403);
        }

        $data = json_decode($json, true);
        $merchantRef = $data['merchant_ref'] ?? null;
        $status = strtoupper($data['status'] ?? '');

        $transaction = Transaction::where('invoice_number', $merchantRef)->first();

        if (! $transaction) {
            return response()->json(['success' => false, 'message' => 'Invoice tidak ditemukan'], 404);
        }

        if ($status === 'PAID' && $transaction->status !== 'paid') {
            $user = $transaction->user;
            $plan = $transaction->plan;

            if ($plan && $plan->type !== 'credit_topup') {
                $isStarter = ((int) $plan->price <= 0);
                $user->update([
                    'plan' => $isStarter ? 'starter' : 'pro',
                    'plan_id' => $plan->id,
                    'project_quota' => null,
                    'pro_expires_at' => $plan->duration_days ? now()->addDays($plan->duration_days) : null,
                ]);
                $user->refresh();
            }

            if ($plan && $plan->ai_credits_bonus > 0) {
                $user->increment('ai_credits', $plan->ai_credits_bonus);
                $user->increment('max_ai_credits', $plan->ai_credits_bonus);
            }

            $transaction->update([
                'status' => 'paid',
                'paid_at' => now(),
            ]);
        }

        return response()->json(['success' => true]);
    }
}
