<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Exception;

class AiProvider extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'model_id',
        'base_url',
        'api_key',
        'priority',
        'status',
        'cooldown_until',
        'total_tokens_used',
        'latency_ms',
        'last_checked_at',
        'last_error',
    ];

    protected $casts = [
        'priority' => 'integer',
        'total_tokens_used' => 'integer',
        'latency_ms' => 'integer',
        'last_checked_at' => 'datetime',
        'cooldown_until' => 'datetime',
    ];

    public function getDecryptedApiKeyAttribute(): string
    {
        if (empty($this->api_key)) {
            return '';
        }
        try {
            return Crypt::decryptString($this->api_key);
        } catch (Exception $e) {
            // Jika disimpan polos
            return $this->api_key;
        }
    }
}
