<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'description',
        'requirements',
        'prd_file_path',
        'tech_stack',
        'design_template_id',
        'custom_design_md',
        'custom_design_screenshot_path',
        'subdomain',
        'custom_domain',
        'custom_domain_verified',
        'storage_path',
        'status',
        'android_package_name',
        'android_app_name',
        'apk_file_path',
        'aab_file_path',
        'build_status',
        'build_logs',
    ];

    protected $casts = [
        'custom_domain_verified' => 'boolean',
        'build_logs' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function designTemplate(): BelongsTo
    {
        return $this->belongsTo(DesignTemplate::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ProjectMessage::class)->orderBy('created_at', 'asc');
    }

    public function getAbsoluteStoragePathAttribute(): string
    {
        if (empty($this->storage_path)) {
            return storage_path('workspaces/' . $this->subdomain);
        }

        if (str_starts_with($this->storage_path, '/') || str_contains($this->storage_path, ':')) {
            return $this->storage_path;
        }

        return base_path($this->storage_path);
    }
}

