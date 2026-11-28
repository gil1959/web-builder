<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'name',
        'description',
        'type',
        'price',
        'ai_credits_bonus',
        'duration_days',
        'max_projects',
        'allow_studio',
        'allow_custom_domain',
        'allow_source_export',
        'allow_android_build',
        'features',
        'features_json',
        'is_active',
        'is_featured',
        'badge_text',
        'badge_color',
    ];

    protected $casts = [
        'price' => 'integer',
        'ai_credits_bonus' => 'integer',
        'duration_days' => 'integer',
        'max_projects' => 'integer',
        'allow_studio' => 'boolean',
        'allow_custom_domain' => 'boolean',
        'allow_source_export' => 'boolean',
        'allow_android_build' => 'boolean',
        'features' => 'array',
        'features_json' => 'array',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
    ];

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'plan_id');
    }

    public function getDisplayFeaturesAttribute(): array
    {
        if (!empty($this->features) && is_array($this->features)) {
            return $this->features;
        }

        $list = [];
        if ($this->type !== 'credit_topup') {
            $maxProj = $this->max_projects ?? 1;
            $list[] = $maxProj > 1
                ? "Hingga {$maxProj} Ruang Kerja Aplikasi Aktif"
                : "{$maxProj} Ruang Kerja Aplikasi Aktif";
            $list[] = $this->allow_studio
                ? 'Akses Penuh Studio AI Engineering'
                : 'Akses Studio Terkunci';
            if ($this->allow_android_build) {
                $list[] = 'Kompilasi Berkas Android APK & AAB';
            }
            if ($this->allow_custom_domain) {
                $list[] = 'Dukungan Custom Domain On-Demand TLS';
            }
            if ($this->allow_source_export) {
                $list[] = 'Unduh Arsip ZIP Sumber Kode';
            }
        }
        if ($this->ai_credits_bonus > 0) {
            $list[] = number_format($this->ai_credits_bonus, 0, ',', '.') . ' Kredit Token AI';
        }

        return $list;
    }

    public function getFeatureMatrix(): array
    {
        $extra = is_array($this->features_json) ? $this->features_json : [];

        return array_merge([
            'create_project' => ($this->max_projects ?? 1) > 0,
            'max_projects' => (int) ($this->max_projects ?? 1),
            'ai_credits_bonus' => (int) ($this->ai_credits_bonus ?? 0),
            'allow_studio' => (bool) $this->allow_studio,
            'allow_source_export' => (bool) $this->allow_source_export,
            'allow_custom_domain' => (bool) $this->allow_custom_domain,
            'allow_android_build' => (bool) $this->allow_android_build,
        ], $extra);
    }
}
