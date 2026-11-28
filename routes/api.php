<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\TripayWebhookController;
use App\Http\Controllers\Api\CaddyTlsVerifyController;

Route::post('/webhooks/tripay', [TripayWebhookController::class, 'handle'])->name('api.webhooks.tripay');
Route::get('/internal/tls-check', [CaddyTlsVerifyController::class, 'verify'])->name('api.internal.tls');

