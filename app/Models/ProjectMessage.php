<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'role',
        'content',
        'tool_calls',
        'attachments',
        'tool_call_id',
        'provider_used',
        'tokens_used',
        'credits_deducted',
    ];

    protected $casts = [
        'tool_calls' => 'array',
        'attachments' => 'array',
        'tokens_used' => 'integer',
        'credits_deducted' => 'integer',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}

