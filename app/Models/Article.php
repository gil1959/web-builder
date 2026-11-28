<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Article extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'content',
        'excerpt',
        'category',
        'thumbnail_path',
        'seo_image_path',
        'meta_keywords',
        'meta_description',
        'social_title',
        'social_description',
        'is_published',
        'published_at',
        'author_id',
        'views_count',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'published_at' => 'datetime',
        'views_count' => 'integer',
    ];

    protected $appends = [
        'thumbnail_url',
        'seo_image_url',
        'reading_time',
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        if (!$this->thumbnail_path) {
            return null;
        }
        if (str_starts_with($this->thumbnail_path, 'http') || str_starts_with($this->thumbnail_path, '/')) {
            return $this->thumbnail_path;
        }
        return '/storage/' . ltrim($this->thumbnail_path, '/');
    }

    public function getSeoImageUrlAttribute(): ?string
    {
        if (!$this->seo_image_path) {
            return $this->thumbnail_url;
        }
        if (str_starts_with($this->seo_image_path, 'http') || str_starts_with($this->seo_image_path, '/')) {
            return $this->seo_image_path;
        }
        return '/storage/' . ltrim($this->seo_image_path, '/');
    }

    public function getReadingTimeAttribute(): int
    {
        $words = str_word_count(strip_tags((string) $this->content));
        return max(1, (int) ceil($words / 200));
    }

    public static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'artikel-' . time();
        $slug = $base;
        $counter = 1;

        while (
            static::where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}
