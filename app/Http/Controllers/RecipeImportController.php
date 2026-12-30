<?php

namespace App\Http\Controllers;

use App\Services\RecipeExtraction\RecipeExtractionManager;
use App\Services\RecipeExtraction\RecipeUrlImporter;
use App\Services\RecipeImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class RecipeImportController extends Controller
{
    public function __construct(
        private readonly RecipeImageService $images,
        private readonly RecipeExtractionManager $extractionManager,
        private readonly RecipeUrlImporter $urlImporter,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Recipes/Import', [
            'aiStatus' => $this->extractionManager->statusSummary(),
        ]);
    }

    public function fromPhotos(Request $request): RedirectResponse
    {
        $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:5'],
            'photos.*' => ['required', 'image', 'max:15360'],
        ]);

        $storedPaths = [];
        foreach ((array) $request->file('photos') as $file) {
            $storedPaths[] = $this->images->storeOptimized($file, 'recipes/originals');
        }

        $result = $this->extractionManager->extractFromStoredPhotos($storedPaths);

        $request->session()->put('pending_recipe_import', [
            ...$result,
            'photos' => $storedPaths,
        ]);

        return redirect()->route('recipes.create', ['draft' => 1]);
    }

    public function fromUrl(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'url', 'max:2048'],
        ]);

        try {
            $result = $this->urlImporter->import($validated['url']);
        } catch (RuntimeException $e) {
            return back()->withErrors(['url' => $e->getMessage()]);
        }

        $request->session()->put('pending_recipe_import', [
            ...$result,
            'photos' => [],
        ]);

        return redirect()->route('recipes.create', ['draft' => 1]);
    }
}
