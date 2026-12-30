<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Recipe extends Model
{
    protected $fillable = [
        'user_id',
        'category_id',
        'source_id',
        'title',
        'slug',
        'description',
        'source_note',
        'source_url',
        'prep_minutes',
        'cook_minutes',
        'total_minutes',
        'servings',
        'servings_unit',
        'oven_temp_c',
        'ingredients',
        'steps',
        'tips',
        'cover_image_path',
        'is_favorite',
        'share_token',
        'search_text',
    ];

    protected function casts(): array
    {
        return [
            'prep_minutes' => 'integer',
            'cook_minutes' => 'integer',
            'total_minutes' => 'integer',
            'servings' => 'float',
            'oven_temp_c' => 'integer',
            'ingredients' => 'array',
            'steps' => 'array',
            'is_favorite' => 'boolean',
        ];
    }

    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'recipe';
        $slug = $base;
        $suffix = 2;

        while (static::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    public function refreshSearchIndex(): void
    {
        $this->loadMissing(['category', 'source', 'tags']);

        $parts = [
            $this->title,
            $this->description,
            $this->source_note,
            $this->tips,
            $this->category?->name,
            $this->source?->name,
            $this->tags->pluck('name')->implode(' '),
        ];

        foreach ((array) $this->ingredients as $ing) {
            if (is_array($ing)) {
                $parts[] = (string) ($ing['name'] ?? '');
                $parts[] = (string) ($ing['note'] ?? '');
                $parts[] = (string) ($ing['section'] ?? '');
            }
        }

        foreach ((array) $this->steps as $step) {
            if (is_array($step)) {
                $parts[] = (string) ($step['instruction'] ?? '');
                $parts[] = (string) ($step['section'] ?? '');
            }
        }

        $this->forceFill([
            'search_text' => mb_strtolower(trim(implode(' ', array_filter($parts)))),
        ])->saveQuietly();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(RecipePhoto::class)->orderBy('sort_order')->orderBy('id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(RecipeLog::class)->orderByDesc('cooked_at')->orderByDesc('id');
    }
}
