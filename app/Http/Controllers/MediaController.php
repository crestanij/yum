<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    public function show(string $path): StreamedResponse
    {
        $clean = ltrim($path, '/');
        if (! str_starts_with($clean, 'recipes/') || str_contains($clean, '..')) {
            abort(404);
        }

        if (! Storage::disk('local')->exists($clean)) {
            abort(404);
        }

        return Storage::disk('local')->response($clean, null, [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function shared(string $token, string $path): StreamedResponse
    {
        $clean = ltrim($path, '/');
        if (! str_starts_with($clean, 'recipes/') || str_contains($clean, '..')) {
            abort(404);
        }

        $recipe = Recipe::query()
            ->where('share_token', $token)
            ->with('photos')
            ->firstOrFail();

        $allowedPaths = array_filter([
            $recipe->cover_image_path,
            ...$recipe->photos->pluck('path')->all(),
        ]);

        if (! in_array($clean, $allowedPaths, true) || ! Storage::disk('local')->exists($clean)) {
            abort(404);
        }

        return Storage::disk('local')->response($clean, null, [
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
