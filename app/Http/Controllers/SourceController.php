<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Source;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SourceController extends Controller
{
    public function index(): Response
    {
        $sources = Source::query()
            ->withCount('recipes')
            ->orderByDesc('recipes_count')
            ->orderBy('name')
            ->get()
            ->map(fn (Source $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'slug' => $s->slug,
                'type' => $s->type,
                'notes' => $s->notes,
                'recipes_count' => (int) $s->recipes_count,
            ]);

        $categoriesChart = Category::query()
            ->withCount('recipes')
            ->orderBy('sort_order')
            ->get()
            ->filter(fn (Category $c) => $c->recipes_count > 0)
            ->values()
            ->map(fn (Category $c) => [
                'name' => $c->name,
                'count' => (int) $c->recipes_count,
                'slug' => $c->slug,
            ]);

        $contributorsChart = $sources
            ->filter(fn (array $s) => $s['recipes_count'] > 0)
            ->take(10)
            ->values()
            ->map(fn (array $s) => [
                'name' => $s['name'],
                'count' => $s['recipes_count'],
                'slug' => $s['slug'],
            ]);

        return Inertia::render('Sources/Index', [
            'sources' => $sources,
            'charts' => [
                'categories' => $categoriesChart,
                'contributors' => $contributorsChart,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:sources,name'],
            'type' => ['required', 'in:family,friend,book,website,original'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        Source::query()->create([
            'name' => trim($validated['name']),
            'slug' => Source::uniqueSlug($validated['name']),
            'type' => $validated['type'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', 'Source added.');
    }

    public function update(Request $request, Source $source): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('sources', 'name')->ignore($source->id)],
            'type' => ['required', 'in:family,friend,book,website,original'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $source->update([
            'name' => trim($validated['name']),
            'slug' => Source::uniqueSlug($validated['name'], $source->id),
            'type' => $validated['type'],
            'notes' => $validated['notes'] ?? null,
        ]);

        $source->recipes()->each(fn ($r) => $r->refreshSearchIndex());

        return back()->with('success', 'Source updated.');
    }

    public function destroy(Source $source): RedirectResponse
    {
        $name = $source->name;
        $source->delete();

        return back()->with('success', "Removed source \"{$name}\".");
    }
}
