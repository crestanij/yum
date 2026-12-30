<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use App\Models\RecipeLog;
use App\Services\RecipeImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RecipeLogController extends Controller
{
    public function __construct(
        private readonly RecipeImageService $images,
    ) {}

    public function store(Request $request, Recipe $recipe): RedirectResponse
    {
        $validated = $request->validate([
            'cooked_at' => ['required', 'date'],
            'rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'max:15360'],
            'set_as_cover' => ['boolean'],
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $this->images->storeOptimized($request->file('photo'), 'recipes/dishes');

            if ($request->boolean('set_as_cover') || ! $recipe->cover_image_path) {
                if ($recipe->cover_image_path && str_starts_with($recipe->cover_image_path, 'recipes/covers/')) {
                    $this->images->deleteIfStored($recipe->cover_image_path);
                }
                $recipe->update(['cover_image_path' => $photoPath]);
            }
        }

        $recipe->logs()->create([
            'user_id' => $request->user()->id,
            'cooked_at' => $validated['cooked_at'],
            'rating' => $validated['rating'] ?? null,
            'notes' => isset($validated['notes']) && trim($validated['notes']) !== '' ? trim($validated['notes']) : null,
            'photo_path' => $photoPath,
        ]);

        return back()->with('success', 'Logged your cook! Notes saved.');
    }

    public function destroy(Recipe $recipe, RecipeLog $log): RedirectResponse
    {
        if ($log->recipe_id !== $recipe->id) {
            abort(404);
        }

        if ($log->photo_path && $recipe->cover_image_path !== $log->photo_path) {
            $this->images->deleteIfStored($log->photo_path);
        }

        $log->delete();

        return back()->with('success', 'Cooking log removed.');
    }
}
