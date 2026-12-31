<?php

namespace App\Models;

use App\Core\Models\CoreUser;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends CoreUser
{
    public function recipes(): HasMany
    {
        return $this->hasMany(Recipe::class);
    }

    public function recipeLogs(): HasMany
    {
        return $this->hasMany(RecipeLog::class);
    }
}
