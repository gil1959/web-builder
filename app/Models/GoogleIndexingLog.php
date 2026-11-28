<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GoogleIndexingLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'url',
        'action_type',
        'auth_mode',
        'status_code',
        'is_success',
        'response_message',
        'response_body',
        'user_id',
    ];

    protected $casts = [
        'status_code' => 'integer',
        'is_success' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
