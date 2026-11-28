<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\SiteSettingService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\JsonResponse;

class ManualPaymentApprovalController extends Controller
{
    public function index(SiteSettingService $settings): Response
    {
        $transactions = Transaction::with(['user', 'plan', 'bankAccount'])
            ->latest()
            ->get();

        $tripayConfig = [
            'merchant_code' => $settings->get('payment_tripay', 'merchant_code', config('tripay.merchant_code', 'TP18928')),
            'api_key' => $settings->get('payment_tripay', 'api_key', config('tripay.api_key', '')),
            'private_key' => $settings->get('payment_tripay', 'private_key', config('tripay.private_key', '')),
            'is_production' => $settings->getBool('payment_tripay', 'is_production', (bool) config('tripay.is_production', false)),
        ];

        return Inertia::render('Admin/Payments', [
            'transactions' => $transactions,
            'tripayConfig' => $tripayConfig,
        ]);
    }

    public function updateTripayConfig(Request $request, SiteSettingService $settings): JsonResponse
    {
        $validated = $request->validate([
            'merchant_code' => 'required|string|max:50',
            'api_key' => 'nullable|string|max:255',
            'private_key' => 'nullable|string|max:255',
            'is_production' => 'required|boolean',
        ]);

        $settings->setGroup('payment_tripay', [
            'merchant_code' => $validated['merchant_code'],
            'api_key' => $validated['api_key'] ?? '',
            'private_key' => $validated['private_key'] ?? '',
            'is_production' => $validated['is_production'] ? '1' : '0',
        ]);
        $settings->applyRuntimeConfigs();

        return response()->json([
            'status' => 'success',
            'message' => 'Konfigurasi gerbang pembayaran TriPay berhasil disimpan.',
            'tripayConfig' => [
                'merchant_code' => $validated['merchant_code'],
                'api_key' => $validated['api_key'] ?? '',
                'private_key' => $validated['private_key'] ?? '',
                'is_production' => $validated['is_production'],
            ],
        ]);
    }

    public function approve(Request $request, Transaction $tx): JsonResponse
    {
        if ($tx->status === 'paid') {
            return response()->json(['status' => 'error', 'message' => 'Transaksi telah lunas sebelumnya.'], 400);
        }

        $user = $tx->user;
        $plan = $tx->plan;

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

        $tx->update([
            'status' => 'paid',
            'paid_at' => now(),
            'admin_notes' => $request->input('notes', 'Disetujui manual oleh administrator.'),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Pembayaran disetujui. Paket dan kredit akun pengguna telah diaktifkan.',
            'transaction' => $tx->fresh()->load(['user', 'plan', 'bankAccount']),
        ]);
    }

    public function reject(Request $request, Transaction $tx): JsonResponse
    {
        $request->validate([
            'reason' => 'required_without:notes|nullable|string|max:1000',
            'notes' => 'nullable|string|max:1000',
        ], [
            'reason.required_without' => 'Alasan penolakan wajib diisi.',
        ]);

        $reason = trim((string) ($request->input('reason') ?: $request->input('notes')));

        $tx->update([
            'status' => 'rejected',
            'admin_notes' => $reason !== '' ? $reason : 'Bukti transfer tidak valid.',
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Transaksi telah ditolak dengan alasan tercatat.',
            'transaction' => $tx->fresh()->load(['user', 'plan', 'bankAccount']),
        ]);
    }
}
