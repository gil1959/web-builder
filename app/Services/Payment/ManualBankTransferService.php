<?php

namespace App\Services\Payment;

use App\Models\BankAccount;
use App\Models\Plan;
use App\Models\Transaction;
use App\Models\User;
use App\Services\SiteSettingService;

class ManualBankTransferService
{
    public function createInvoice(User $user, Plan $plan, BankAccount $bankAccount): Transaction
    {
        $settings = app(SiteSettingService::class);
        $minCode = max(1, $settings->getInt('payment_offline', 'unique_code_min', 101));
        $maxCode = max($minCode, $settings->getInt('payment_offline', 'unique_code_max', 999));

        $uniqueCode = random_int($minCode, $maxCode);
        $totalAmount = $plan->price + $uniqueCode;
        $invoiceNumber = 'INV' . date('Ymd') . random_int(1000, 9999);

        return Transaction::create([
            'invoice_number' => $invoiceNumber,
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'payment_type' => 'manual_transfer',
            'payment_channel' => $bankAccount->bank_name,
            'bank_account_id' => $bankAccount->id,
            'base_amount' => $plan->price,
            'unique_code' => $uniqueCode,
            'fee_amount' => 0,
            'total_amount' => $totalAmount,
            'status' => 'unpaid',
            'expired_at' => now()->addDay(),
        ]);
    }
}
