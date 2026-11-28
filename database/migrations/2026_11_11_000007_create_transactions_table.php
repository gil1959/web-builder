<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 50)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('plans')->restrictOnDelete();
            $table->enum('payment_type', ['tripay', 'manual_transfer']);
            $table->string('payment_channel', 50);
            $table->string('tripay_reference', 100)->nullable();
            $table->foreignId('bank_account_id')->nullable()->constrained('bank_accounts')->nullOnDelete();
            $table->bigInteger('base_amount');
            $table->integer('unique_code')->default(0);
            $table->bigInteger('fee_amount')->default(0);
            $table->bigInteger('total_amount');
            $table->string('payment_proof_path', 255)->nullable();
            $table->enum('status', ['unpaid', 'waiting_verification', 'paid', 'expired', 'failed', 'rejected'])->default('unpaid');
            $table->text('admin_notes')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expired_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};

