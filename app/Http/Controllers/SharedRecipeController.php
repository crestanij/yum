<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use Inertia\Inertia;
use Inertia\Response;

class SharedRecipeController extends Controller
{
    public function show(string $token): Response
    {
        $recipe = Recipe::query()
            ->where('share_token', $token)
            ->with(['category', 'source', 'tags', 'photos'])
            ->firstOrFail();

        return Inertia::render('Recipes/Shared', [
            'recipe' => [
                'id' => $recipe->id,
                'title' => $recipe->title,
                'description' => $recipe->description,
                'category' => $recipe->category ? [
                    'name' => $recipe->category->name,
                    'icon' => $recipe->category->icon,
                ] : null,
                'source' => $recipe->source ? [
                    'name' => $recipe->source->name,
                    'type' => $recipe->source->type,
                ] : null,
                'source_note' => $recipe->source_note,
                'source_url' => $recipe->source_url,
                'tags' => $recipe->tags->pluck('name')->values()->all(),
                'prep_minutes' => $recipe->prep_minutes,
                'cook_minutes' => $recipe->cook_minutes,
                'total_minutes' => $recipe->total_minutes,
                'servings' => $recipe->servings,
                'servings_unit' => $recipe->servings_unit,
                'oven_temp_c' => $recipe->oven_temp_c,
                'ingredients' => $recipe->ingredients ?? [],
                'steps' => $recipe->steps ?? [],
                'tips' => $recipe->tips,
                'cover_url' => $recipe->cover_image_path
                    ? route('shared.media', ['token' => $token, 'path' => $recipe->cover_image_path])
                    : null,
                'original_photos' => $recipe->photos
                    ->where('kind', 'original_card')
                    ->values()
                    ->map(fn ($p) => [
                        'id' => $p->id,
                        'url' => route('shared.media', ['token' => $token, 'path' => $p->path]),
                        'caption' => $p->caption,
                    ])
                    ->all(),
            ],
        ]);
    }
}
