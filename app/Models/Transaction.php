<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'user_id',
        'plan_id',
        'payment_type',
        'payment_channel',
        'tripay_reference',
        'bank_account_id',
        'base_amount',
        'unique_code',
        'fee_amount',
        'total_amount',
        'payment_proof_path',
        'status',
        'admin_notes',
        'paid_at',
        'expired_at',
    ];

    protected $casts = [
        'base_amount' => 'integer',
        'unique_code' => 'integer',
        'fee_amount' => 'integer',
        'total_amount' => 'integer',
        'paid_at' => 'datetime',
        'expired_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }
}

