<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\Plan;
use App\Models\Transaction;
use App\Services\ImageUploadService;
use App\Services\Payment\ManualBankTransferService;
use App\Services\Payment\TripayPaymentService;
use App\Services\SiteSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\JsonResponse;

class BillingController extends Controller
{
    public function index(
        Request $request,
        SiteSettingService $settings,
        TripayPaymentService $tripayService
    ): Response {
        $plans = Plan::where('is_active', true)->orderBy('price')->get()->map(function ($plan) {
            $arr = $plan->toArray();
            $arr['features'] = $plan->display_features;
            return $arr;
        });

        $bankAccounts = BankAccount::where('is_active', true)->get();
        $transactions = $request->user()->transactions()->with(['plan', 'bankAccount'])->latest()->get();

        $offlineEnabled = $settings->getBool('payment_offline', 'is_enabled', true);
        $tripayEnabled = $settings->getBool('payment_tripay', 'is_enabled', true);

        $paymentMethods = [];

        if ($tripayEnabled) {
            foreach ($tripayService->getActiveChannels() as $ch) {
                $paymentMethods[] = [
                    'uid' => 'tripay_' . $ch['code'],
                    'provider' => 'tripay',
                    'code' => $ch['code'],
                    'bank_account_id' => null,
                    'name' => $ch['name'],
                    'subtitle' => $ch['group'] ?: 'Konfirmasi Instan',
                    'logo_url' => $ch['icon_url'],
                ];
            }
        }

        if ($offlineEnabled) {
            foreach ($bankAccounts as $bank) {
                $paymentMethods[] = [
                    'uid' => 'bank_' . $bank->id,
                    'provider' => 'manual',
                    'code' => $bank->bank_name,
                    'bank_account_id' => $bank->id,
                    'name' => $bank->bank_name,
                    'subtitle' => 'a.n. ' . $bank->account_holder,
                    'logo_url' => $bank->logo_url,
                ];
            }
        }

        $paymentConfig = [
            'offline_enabled' => $offlineEnabled,
            'unique_code_min' => $settings->getInt('payment_offline', 'unique_code_min', 101),
            'unique_code_max' => $settings->getInt('payment_offline', 'unique_code_max', 999),
            'tripay_enabled' => $tripayEnabled,
        ];

        return Inertia::render('Billing/Index', [
            'plans' => $plans,
            'bankAccounts' => $bankAccounts,
            'paymentMethods' => $paymentMethods,
            'transactions' => $transactions,
            'paymentConfig' => $paymentConfig,
        ]);
    }

    public function showPaymentPage(Request $request, Transaction $transaction): Response|RedirectResponse
    {
        if ($request->user()->id !== $transaction->user_id && !$request->user()->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $transaction->load(['plan', 'bankAccount']);

        if ($transaction->payment_type === 'tripay') {
            $meta = json_decode((string) $transaction->admin_notes, true);
            if ($transaction->status === 'unpaid' && !empty($meta['checkout_url'])) {
                return redirect()->away($meta['checkout_url']);
            }

            return Inertia::render('Billing/PayOffline', [
                'transaction' => $transaction,
                'tripayMeta' => is_array($meta) ? $meta : null,
            ]);
        }

        return Inertia::render('Billing/PayOffline', [
            'transaction' => $transaction,
            'tripayMeta' => null,
        ]);
    }

    public function checkoutTripay(Request $request, TripayPaymentService $tripayService, SiteSettingService $settings): JsonResponse
    {
        if (!$settings->getBool('payment_tripay', 'is_enabled', true)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Pembayaran gateway saat ini sedang dinonaktifkan oleh administrator.',
            ], 422);
        }

        $validated = $request->validate([
            'plan_id' => 'required|exists:plans,id',
            'channel' => 'required|string',
        ]);

        $plan = Plan::findOrFail($validated['plan_id']);
        $transaction = $tripayService->createTransaction($request->user(), $plan, $validated['channel']);
        $meta = json_decode((string) $transaction->admin_notes, true);
        $checkoutUrl = is_array($meta) ? ($meta['checkout_url'] ?? null) : null;

        return response()->json([
            'status' => 'success',
            'transaction' => $transaction->load('plan'),
            'redirect_url' => $checkoutUrl ?: route('billing.pay', $transaction->id),
            'is_external' => !empty($checkoutUrl),
        ]);
    }

    public function checkoutManual(Request $request, ManualBankTransferService $manualService, SiteSettingService $settings): JsonResponse
    {
        if (!$settings->getBool('payment_offline', 'is_enabled', true)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Pembayaran transfer bank saat ini sedang dinonaktifkan oleh administrator.',
            ], 422);
        }

        $validated = $request->validate([
            'plan_id' => 'required|exists:plans,id',
            'bank_account_id' => 'required|exists:bank_accounts,id',
        ]);

        $plan = Plan::findOrFail($validated['plan_id']);
        $bankAccount = BankAccount::findOrFail($validated['bank_account_id']);

        $transaction = $manualService->createInvoice($request->user(), $plan, $bankAccount);

        return response()->json([
            'status' => 'success',
            'transaction' => $transaction->load(['plan', 'bankAccount']),
            'redirect_url' => route('billing.pay', $transaction->id),
            'is_external' => false,
        ]);
    }

    public function uploadProof(Request $request, Transaction $transaction, ImageUploadService $uploader): JsonResponse
    {
        if ($request->user()->id !== $transaction->user_id && ! $request->user()->isAdmin()) {
            abort(403);
        }

        $request->validate([
            'proof_image' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
        ], [
            'proof_image.required' => 'Berkas bukti transfer wajib diunggah.',
            'proof_image.image' => 'Berkas harus berupa gambar.',
            'proof_image.mimes' => 'Format gambar yang diperbolehkan adalah JPG, PNG, atau WebP.',
            'proof_image.max' => 'Ukuran berkas maksimal adalah 5 Megabyte.',
        ]);

        $uploader->deleteImage($transaction->payment_proof_path);
        $path = $uploader->storeImage(
            $request->file('proof_image'),
            'proofs',
            'proof_' . ($transaction->invoice_number ?: $transaction->id)
        );

        $transaction->update([
            'payment_proof_path' => $path,
            'status' => 'waiting_verification',
        ]);

        $request->session()->flash('message', 'Pembayaran Anda sedang diproses.');

        return response()->json([
            'status' => 'success',
            'message' => 'Pembayaran Anda sedang diproses.',
            'redirect' => '/billing',
            'transaction' => $transaction->fresh()->load(['plan', 'bankAccount']),
            'proof_url' => '/storage/' . $path,
        ]);
    }
}
