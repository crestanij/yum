<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Source extends Model
{
    public const TYPES = ['family', 'friend', 'book', 'website', 'original'];

    protected $fillable = [
        'name',
        'slug',
        'type',
        'notes',
    ];

    protected static function booted(): void
    {
        static::creating(function (Source $source): void {
            if (! $source->slug) {
                $source->slug = static::uniqueSlug($source->name);
            }
        });
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'source';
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

    public static function findOrCreateByName(string $name, string $type = 'family'): self
    {
        $clean = preg_replace('/\s+/', ' ', trim($name)) ?? trim($name);
        $existing = static::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($clean)])
            ->first();

        if ($existing) {
            return $existing;
        }

        return static::query()->create([
            'name' => $clean,
            'slug' => static::uniqueSlug($clean),
            'type' => in_array($type, self::TYPES, true) ? $type : 'family',
        ]);
    }

    public function recipes(): HasMany
    {
        return $this->hasMany(Recipe::class);
    }
}
