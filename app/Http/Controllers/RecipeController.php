<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Recipe;
use App\Models\RecipePhoto;
use App\Models\Source;
use App\Models\Tag;
use App\Services\RecipeImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class RecipeController extends Controller
{
    public function __construct(
        private readonly RecipeImageService $images,
    ) {}

    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));
        $categorySlug = trim((string) $request->query('category', ''));
        $sourceSlug = trim((string) $request->query('source', ''));
        $tagSlug = trim((string) $request->query('tag', ''));
        $favorite = $request->boolean('favorite');
        $maxTime = $request->integer('max_time');
        $sort = (string) $request->query('sort', 'newest');

        $query = Recipe::query()
            ->with(['category:id,name,slug,icon', 'source:id,name,slug,type', 'tags:id,name,slug', 'user:id,name'])
            ->withCount(['logs', 'photos'])
            ->withAvg('logs', 'rating')
            ->withMax('logs', 'cooked_at');

        if ($q !== '') {
            $terms = array_filter(preg_split('/\s+/', mb_strtolower($q)) ?: []);
            foreach ($terms as $term) {
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $term).'%';
                $query->where(function ($sub) use ($like): void {
                    $sub->where('search_text', 'like', $like)
                        ->orWhereRaw('LOWER(title) LIKE ?', [$like]);
                });
            }
        }

        if ($categorySlug !== '') {
            $query->whereHas('category', fn ($c) => $c->where('slug', $categorySlug));
        }

        if ($sourceSlug !== '') {
            $query->whereHas('source', fn ($s) => $s->where('slug', $sourceSlug));
        }

        if ($tagSlug !== '') {
            $query->whereHas('tags', fn ($t) => $t->where('slug', $tagSlug));
        }

        if ($favorite) {
            $query->where('is_favorite', true);
        }

        if ($maxTime > 0) {
            $query->whereNotNull('total_minutes')->where('total_minutes', '<=', $maxTime);
        }

        match ($sort) {
            'alpha' => $query->orderByRaw('LOWER(title) ASC'),
            'quickest' => $query->orderByRaw('CASE WHEN total_minutes IS NULL THEN 1 ELSE 0 END, total_minutes ASC, id DESC'),
            'rating' => $query->orderByDesc('logs_avg_rating')->orderByDesc('is_favorite')->orderByDesc('created_at'),
            'cooked' => $query->orderByDesc('logs_max_cooked_at')->orderByDesc('logs_count')->orderByDesc('created_at'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        $recipes = $query->get()->map(fn (Recipe $r) => [
            'id' => $r->id,
            'slug' => $r->slug,
            'title' => $r->title,
            'description' => $r->description,
            'category' => $r->category ? [
                'id' => $r->category->id,
                'name' => $r->category->name,
                'slug' => $r->category->slug,
                'icon' => $r->category->icon,
            ] : null,
            'source' => $r->source ? [
                'id' => $r->source->id,
                'name' => $r->source->name,
                'slug' => $r->source->slug,
                'type' => $r->source->type,
            ] : null,
            'tags' => $r->tags->map(fn (Tag $t) => ['id' => $t->id, 'name' => $t->name, 'slug' => $t->slug])->all(),
            'prep_minutes' => $r->prep_minutes,
            'cook_minutes' => $r->cook_minutes,
            'total_minutes' => $r->total_minutes,
            'servings' => $r->servings,
            'servings_unit' => $r->servings_unit,
            'is_favorite' => (bool) $r->is_favorite,
            'cover_url' => $r->cover_image_path ? route('media.show', ['path' => $r->cover_image_path]) : null,
            'logs_count' => (int) $r->logs_count,
            'photos_count' => (int) $r->photos_count,
            'avg_rating' => $r->logs_avg_rating !== null ? round((float) $r->logs_avg_rating, 1) : null,
            'last_cooked_at' => $r->logs_max_cooked_at,
            'added_by' => $r->user?->name,
            'created_at' => $r->created_at?->toISOString(),
        ]);

        $categories = Category::query()
            ->withCount('recipes')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'icon', 'sort_order']);

        $sources = Source::query()
            ->withCount('recipes')
            ->orderByDesc('recipes_count')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'type']);

        $tags = Tag::query()
            ->withCount('recipes')
            ->orderByDesc('recipes_count')
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        return Inertia::render('Recipes/Index', [
            'recipes' => $recipes,
            'totalRecipesCount' => Recipe::query()->count(),
            'categories' => $categories,
            'sources' => $sources,
            'tags' => $tags,
            'filters' => [
                'q' => $q,
                'category' => $categorySlug,
                'source' => $sourceSlug,
                'tag' => $tagSlug,
                'favorite' => $favorite,
                'max_time' => $maxTime > 0 ? $maxTime : null,
                'sort' => $sort,
            ],
        ]);
    }

    public function random(Request $request): RedirectResponse
    {
        $categorySlug = trim((string) $request->query('category', ''));

        $recipe = Recipe::query()
            ->when($categorySlug !== '', fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $categorySlug)))
            ->inRandomOrder()
            ->first();

        if (! $recipe) {
            return redirect()->route('recipes.index')->with('status', 'Add a recipe first to try Surprise Me!');
        }

        return redirect()->route('recipes.show', $recipe);
    }

    public function create(Request $request): Response
    {
        $draftPayload = null;
        if ($request->boolean('draft')) {
            $draftPayload = $request->session()->get('pending_recipe_import');
        } else {
            $request->session()->forget('pending_recipe_import');
        }

        $categories = Category::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug', 'icon']);
        $sources = Source::query()->orderBy('name')->get(['id', 'name', 'slug', 'type']);
        $tags = Tag::query()->orderBy('name')->get(['id', 'name', 'slug']);

        // Auto-match AI suggested category to an existing category ID.
        $matchedCategoryId = null;
        $suggestedCat = is_array($draftPayload) ? ($draftPayload['draft']['category_suggestion'] ?? null) : null;
        if (is_string($suggestedCat) && $suggestedCat !== '') {
            $match = $categories->first(fn (Category $c) => strcasecmp($c->name, $suggestedCat) === 0)
                ?? $categories->first(fn (Category $c) => str_contains(mb_strtolower($c->name), mb_strtolower($suggestedCat))
                    || str_contains(mb_strtolower($suggestedCat), mb_strtolower($c->name)));
            $matchedCategoryId = $match?->id;
        }

        return Inertia::render('Recipes/Form', [
            'recipe' => null,
            'draft' => is_array($draftPayload) ? [
                ...$draftPayload['draft'],
                'category_id' => $matchedCategoryId,
                'notice' => $draftPayload['notice'] ?? null,
                'mode' => $draftPayload['mode'] ?? 'manual',
                'provider' => $draftPayload['provider'] ?? null,
                'photos' => array_map(fn (string $path) => [
                    'path' => $path,
                    'url' => route('media.show', ['path' => $path]),
                ], (array) ($draftPayload['photos'] ?? [])),
            ] : null,
            'categories' => $categories,
            'sources' => $sources,
            'tags' => $tags,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateRecipe($request);

        $sourceId = $this->resolveSourceId($validated);
        $prep = $validated['prep_minutes'] ?? null;
        $cook = $validated['cook_minutes'] ?? null;
        $total = ($prep !== null || $cook !== null) ? ((int) $prep + (int) $cook) : null;

        $coverPath = null;
        if ($request->hasFile('cover_image')) {
            $coverPath = $this->images->storeOptimized($request->file('cover_image'), 'recipes/covers');
        }

        $recipe = Recipe::query()->create([
            'user_id' => $request->user()->id,
            'category_id' => $validated['category_id'] ?? null,
            'source_id' => $sourceId,
            'title' => $validated['title'],
            'slug' => Recipe::uniqueSlug($validated['title']),
            'description' => $validated['description'] ?? null,
            'source_note' => $validated['source_note'] ?? null,
            'source_url' => $validated['source_url'] ?? null,
            'prep_minutes' => $prep,
            'cook_minutes' => $cook,
            'total_minutes' => $total,
            'servings' => $validated['servings'] ?? null,
            'servings_unit' => $validated['servings_unit'] ?? null,
            'oven_temp_c' => $validated['oven_temp_c'] ?? null,
            'ingredients' => $this->normalizeIngredients($validated['ingredients'] ?? []),
            'steps' => $this->normalizeSteps($validated['steps'] ?? []),
            'tips' => $validated['tips'] ?? null,
            'cover_image_path' => $coverPath,
            'is_favorite' => (bool) ($validated['is_favorite'] ?? false),
        ]);

        $this->syncTags($recipe, $validated['tags'] ?? []);

        $sortOrder = 0;
        foreach ((array) ($validated['attached_photo_paths'] ?? []) as $path) {
            if (is_string($path) && str_starts_with($path, 'recipes/') && ! str_contains($path, '..')) {
                $recipe->photos()->create([
                    'path' => $path,
                    'kind' => RecipePhoto::KIND_ORIGINAL_CARD,
                    'sort_order' => $sortOrder++,
                ]);
            }
        }

        if ($request->hasFile('original_photos')) {
            foreach ((array) $request->file('original_photos') as $file) {
                $stored = $this->images->storeOptimized($file, 'recipes/originals');
                $recipe->photos()->create([
                    'path' => $stored,
                    'kind' => RecipePhoto::KIND_ORIGINAL_CARD,
                    'sort_order' => $sortOrder++,
                ]);
            }
        }

        $recipe->refreshSearchIndex();
        $request->session()->forget('pending_recipe_import');

        return redirect()->route('recipes.show', $recipe)->with('success', "Saved \"{$recipe->title}\" to Yum!");
    }

    public function show(Recipe $recipe): Response
    {
        $recipe->load(['category', 'source', 'tags', 'user:id,name', 'photos', 'logs.user:id,name']);

        return Inertia::render('Recipes/Show', [
            'recipe' => [
                'id' => $recipe->id,
                'slug' => $recipe->slug,
                'title' => $recipe->title,
                'description' => $recipe->description,
                'category' => $recipe->category ? [
                    'id' => $recipe->category->id,
                    'name' => $recipe->category->name,
                    'slug' => $recipe->category->slug,
                    'icon' => $recipe->category->icon,
                ] : null,
                'source' => $recipe->source ? [
                    'id' => $recipe->source->id,
                    'name' => $recipe->source->name,
                    'slug' => $recipe->source->slug,
                    'type' => $recipe->source->type,
                    'notes' => $recipe->source->notes,
                ] : null,
                'source_note' => $recipe->source_note,
                'source_url' => $recipe->source_url,
                'tags' => $recipe->tags->map(fn (Tag $t) => ['id' => $t->id, 'name' => $t->name, 'slug' => $t->slug])->all(),
                'prep_minutes' => $recipe->prep_minutes,
                'cook_minutes' => $recipe->cook_minutes,
                'total_minutes' => $recipe->total_minutes,
                'servings' => $recipe->servings,
                'servings_unit' => $recipe->servings_unit,
                'oven_temp_c' => $recipe->oven_temp_c,
                'ingredients' => $recipe->ingredients ?? [],
                'steps' => $recipe->steps ?? [],
                'tips' => $recipe->tips,
                'is_favorite' => (bool) $recipe->is_favorite,
                'cover_url' => $recipe->cover_image_path ? route('media.show', ['path' => $recipe->cover_image_path]) : null,
                'share_token' => $recipe->share_token,
                'share_url' => $recipe->share_token ? route('shared.recipe', ['token' => $recipe->share_token]) : null,
                'added_by' => $recipe->user?->name,
                'created_at' => $recipe->created_at?->toISOString(),
                'updated_at' => $recipe->updated_at?->toISOString(),
                'photos' => $recipe->photos->map(fn (RecipePhoto $p) => [
                    'id' => $p->id,
                    'path' => $p->path,
                    'url' => route('media.show', ['path' => $p->path]),
                    'kind' => $p->kind,
                    'caption' => $p->caption,
                ])->all(),
                'logs' => $recipe->logs->map(fn ($log) => [
                    'id' => $log->id,
                    'cooked_at' => $log->cooked_at?->format('Y-m-d'),
                    'rating' => $log->rating,
                    'notes' => $log->notes,
                    'photo_url' => $log->photo_path ? route('media.show', ['path' => $log->photo_path]) : null,
                    'user_name' => $log->user?->name ?? 'Family Member',
                    'created_at' => $log->created_at?->toISOString(),
                ])->all(),
            ],
        ]);
    }

    public function edit(Recipe $recipe): Response
    {
        $recipe->load(['tags', 'photos', 'source']);

        return Inertia::render('Recipes/Form', [
            'recipe' => [
                'id' => $recipe->id,
                'title' => $recipe->title,
                'description' => $recipe->description,
                'category_id' => $recipe->category_id,
                'source_name' => $recipe->source?->name ?? '',
                'source_type' => $recipe->source?->type ?? 'family',
                'source_note' => $recipe->source_note,
                'source_url' => $recipe->source_url,
                'tags' => $recipe->tags->pluck('name')->values()->all(),
                'prep_minutes' => $recipe->prep_minutes,
                'cook_minutes' => $recipe->cook_minutes,
                'servings' => $recipe->servings,
                'servings_unit' => $recipe->servings_unit,
                'oven_temp_c' => $recipe->oven_temp_c,
                'ingredients' => $recipe->ingredients ?? [],
                'steps' => $recipe->steps ?? [],
                'tips' => $recipe->tips,
                'is_favorite' => (bool) $recipe->is_favorite,
                'cover_url' => $recipe->cover_image_path ? route('media.show', ['path' => $recipe->cover_image_path]) : null,
                'photos' => $recipe->photos->map(fn (RecipePhoto $p) => [
                    'id' => $p->id,
                    'path' => $p->path,
                    'url' => route('media.show', ['path' => $p->path]),
                    'kind' => $p->kind,
                ])->all(),
            ],
            'draft' => null,
            'categories' => Category::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug', 'icon']),
            'sources' => Source::query()->orderBy('name')->get(['id', 'name', 'slug', 'type']),
            'tags' => Tag::query()->orderBy('name')->get(['id', 'name', 'slug']),
        ]);
    }

    public function update(Request $request, Recipe $recipe): RedirectResponse
    {
        $validated = $this->validateRecipe($request);
        $sourceId = $this->resolveSourceId($validated);

        $prep = $validated['prep_minutes'] ?? null;
        $cook = $validated['cook_minutes'] ?? null;
        $total = ($prep !== null || $cook !== null) ? ((int) $prep + (int) $cook) : null;

        $coverPath = $recipe->cover_image_path;
        if ($request->boolean('remove_cover') && $coverPath) {
            $this->images->deleteIfStored($coverPath);
            $coverPath = null;
        }
        if ($request->hasFile('cover_image')) {
            $this->images->deleteIfStored($coverPath);
            $coverPath = $this->images->storeOptimized($request->file('cover_image'), 'recipes/covers');
        }

        $recipe->update([
            'category_id' => $validated['category_id'] ?? null,
            'source_id' => $sourceId,
            'title' => $validated['title'],
            'slug' => $recipe->title !== $validated['title'] ? Recipe::uniqueSlug($validated['title'], $recipe->id) : $recipe->slug,
            'description' => $validated['description'] ?? null,
            'source_note' => $validated['source_note'] ?? null,
            'source_url' => $validated['source_url'] ?? null,
            'prep_minutes' => $prep,
            'cook_minutes' => $cook,
            'total_minutes' => $total,
            'servings' => $validated['servings'] ?? null,
            'servings_unit' => $validated['servings_unit'] ?? null,
            'oven_temp_c' => $validated['oven_temp_c'] ?? null,
            'ingredients' => $this->normalizeIngredients($validated['ingredients'] ?? []),
            'steps' => $this->normalizeSteps($validated['steps'] ?? []),
            'tips' => $validated['tips'] ?? null,
            'cover_image_path' => $coverPath,
            'is_favorite' => (bool) ($validated['is_favorite'] ?? false),
        ]);

        $this->syncTags($recipe, $validated['tags'] ?? []);

        if ($request->hasFile('original_photos')) {
            $sortOrder = (int) $recipe->photos()->max('sort_order') + 1;
            foreach ((array) $request->file('original_photos') as $file) {
                $stored = $this->images->storeOptimized($file, 'recipes/originals');
                $recipe->photos()->create([
                    'path' => $stored,
                    'kind' => RecipePhoto::KIND_ORIGINAL_CARD,
                    'sort_order' => $sortOrder++,
                ]);
            }
        }

        $recipe->refreshSearchIndex();

        return redirect()->route('recipes.show', $recipe)->with('success', 'Recipe updated.');
    }

    public function destroy(Recipe $recipe): RedirectResponse
    {
        $title = $recipe->title;

        $this->images->deleteIfStored($recipe->cover_image_path);
        foreach ($recipe->photos as $photo) {
            $this->images->deleteIfStored($photo->path);
        }
        foreach ($recipe->logs as $log) {
            $this->images->deleteIfStored($log->photo_path);
        }

        $recipe->delete();

        return redirect()->route('recipes.index')->with('success', "Deleted \"{$title}\".");
    }

    public function toggleFavorite(Recipe $recipe): RedirectResponse
    {
        $recipe->update(['is_favorite' => ! $recipe->is_favorite]);

        return back();
    }

    public function toggleShare(Recipe $recipe): RedirectResponse
    {
        if ($recipe->share_token) {
            $recipe->update(['share_token' => null]);

            return back()->with('success', 'Public share link disabled.');
        }

        $recipe->update(['share_token' => Str::random(24)]);

        return back()->with('success', 'Public share link created!');
    }

    public function deletePhoto(Recipe $recipe, RecipePhoto $photo): RedirectResponse
    {
        if ($photo->recipe_id !== $recipe->id) {
            abort(404);
        }

        $this->images->deleteIfStored($photo->path);
        $photo->delete();

        return back()->with('success', 'Photo removed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateRecipe(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'source_name' => ['nullable', 'string', 'max:120'],
            'source_type' => ['nullable', 'in:family,friend,book,website,original'],
            'source_note' => ['nullable', 'string', 'max:1000'],
            'source_url' => ['nullable', 'url', 'max:2048'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:60'],
            'prep_minutes' => ['nullable', 'integer', 'min:0', 'max:10080'],
            'cook_minutes' => ['nullable', 'integer', 'min:0', 'max:10080'],
            'servings' => ['nullable', 'numeric', 'min:0.1', 'max:1000'],
            'servings_unit' => ['nullable', 'string', 'max:64'],
            'oven_temp_c' => ['nullable', 'integer', 'min:50', 'max:350'],
            'ingredients' => ['required', 'array', 'min:1'],
            'ingredients.*.section' => ['nullable', 'string', 'max:120'],
            'ingredients.*.quantity' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'ingredients.*.quantity_text' => ['nullable', 'string', 'max:40'],
            'ingredients.*.unit' => ['nullable', 'string', 'max:40'],
            'ingredients.*.name' => ['required', 'string', 'max:250'],
            'ingredients.*.note' => ['nullable', 'string', 'max:250'],
            'steps' => ['required', 'array', 'min:1'],
            'steps.*.section' => ['nullable', 'string', 'max:120'],
            'steps.*.instruction' => ['required', 'string', 'max:4000'],
            'steps.*.timer_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'tips' => ['nullable', 'string', 'max:4000'],
            'is_favorite' => ['boolean'],
            'cover_image' => ['nullable', 'image', 'max:15360'],
            'remove_cover' => ['boolean'],
            'attached_photo_paths' => ['nullable', 'array'],
            'attached_photo_paths.*' => ['string', 'max:255'],
            'original_photos' => ['nullable', 'array', 'max:5'],
            'original_photos.*' => ['image', 'max:15360'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function resolveSourceId(array $validated): ?int
    {
        $sourceName = trim((string) ($validated['source_name'] ?? ''));
        if ($sourceName === '') {
            return null;
        }

        $source = Source::findOrCreateByName($sourceName, (string) ($validated['source_type'] ?? 'family'));

        return $source->id;
    }

    /**
     * @param  array<int, string>  $tagNames
     */
    private function syncTags(Recipe $recipe, array $tagNames): void
    {
        $ids = [];
        foreach ($tagNames as $name) {
            $clean = trim($name);
            if ($clean !== '') {
                $ids[] = Tag::findOrCreateByName($clean)->id;
            }
        }
        $recipe->tags()->sync(array_values(array_unique($ids)));
    }

    /**
     * @param  array<int, array<string, mixed>>  $raw
     * @return array<int, array<string, mixed>>
     */
    private function normalizeIngredients(array $raw): array
    {
        $out = [];
        foreach ($raw as $item) {
            $name = trim((string) ($item['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $qty = isset($item['quantity']) && $item['quantity'] !== '' && is_numeric($item['quantity'])
                ? round((float) $item['quantity'], 3)
                : null;
            $qtyText = isset($item['quantity_text']) && trim((string) $item['quantity_text']) !== ''
                ? trim((string) $item['quantity_text'])
                : ($qty !== null ? (string) $qty : null);

            $out[] = [
                'section' => isset($item['section']) && trim((string) $item['section']) !== '' ? trim((string) $item['section']) : null,
                'quantity' => $qty,
                'quantity_text' => $qtyText,
                'unit' => isset($item['unit']) && trim((string) $item['unit']) !== '' ? trim((string) $item['unit']) : null,
                'name' => $name,
                'note' => isset($item['note']) && trim((string) $item['note']) !== '' ? trim((string) $item['note']) : null,
            ];
        }

        return $out;
    }

    /**
     * @param  array<int, array<string, mixed>>  $raw
     * @return array<int, array<string, mixed>>
     */
    private function normalizeSteps(array $raw): array
    {
        $out = [];
        foreach ($raw as $step) {
            $instruction = trim((string) ($step['instruction'] ?? ''));
            if ($instruction === '') {
                continue;
            }
            $out[] = [
                'section' => isset($step['section']) && trim((string) $step['section']) !== '' ? trim((string) $step['section']) : null,
                'instruction' => $instruction,
                'timer_minutes' => isset($step['timer_minutes']) && is_numeric($step['timer_minutes']) && (int) $step['timer_minutes'] > 0
                    ? (int) $step['timer_minutes']
                    : null,
            ];
        }

        return $out;
    }
}
