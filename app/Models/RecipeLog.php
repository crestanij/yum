<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecipeLog extends Model
{
    protected $fillable = [
        'recipe_id',
        'user_id',
        'cooked_at',
        'rating',
        'notes',
        'photo_path',
    ];

    protected function casts(): array
    {
        return [
            'cooked_at' => 'date:Y-m-d',
            'rating' => 'integer',
        ];
    }

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
