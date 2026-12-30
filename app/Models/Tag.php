<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Tag extends Model
{
    protected $fillable = [
        'name',
        'slug',
    ];

    public static function findOrCreateByName(string $name): self
    {
        $clean = mb_strtolower(preg_replace('/\s+/', ' ', trim(ltrim($name, '#'))) ?? trim($name));
        $slug = Str::slug($clean) ?: Str::random(6);

        $existing = static::query()
            ->where('slug', $slug)
            ->orWhereRaw('LOWER(name) = ?', [$clean])
            ->first();

        if ($existing) {
            return $existing;
        }

        return static::query()->create([
            'name' => $clean,
            'slug' => $slug,
        ]);
    }

    public function recipes(): BelongsToMany
    {
        return $this->belongsToMany(Recipe::class);
    }
}
