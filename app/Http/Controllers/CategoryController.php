<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Categories/Index', [
            'categories' => Category::query()
                ->withCount('recipes')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name', 'slug', 'icon', 'sort_order']),
            'tags' => Tag::query()
                ->withCount('recipes')
                ->orderByDesc('recipes_count')
                ->orderBy('name')
                ->get(['id', 'name', 'slug']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80', 'unique:categories,name'],
            'icon' => ['nullable', 'string', 'max:64'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        Category::query()->create([
            'name' => trim($validated['name']),
            'slug' => Str::slug($validated['name']),
            'icon' => $validated['icon'] ?: 'utensils',
            'sort_order' => $validated['sort_order'] ?? ((int) Category::query()->max('sort_order') + 10),
        ]);

        return back()->with('success', 'Category added.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('categories', 'name')->ignore($category->id)],
            'icon' => ['nullable', 'string', 'max:64'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $category->update([
            'name' => trim($validated['name']),
            'slug' => Str::slug($validated['name']),
            'icon' => $validated['icon'] ?: $category->icon,
            'sort_order' => $validated['sort_order'] ?? $category->sort_order,
        ]);

        $category->recipes()->each(fn ($r) => $r->refreshSearchIndex());

        return back()->with('success', 'Category updated.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $name = $category->name;
        $category->delete();

        return back()->with('success', "Deleted category \"{$name}\".");
    }

    public function destroyTag(Tag $tag): RedirectResponse
    {
        $name = $tag->name;
        $tag->delete();

        return back()->with('success', "Deleted tag \"#{$name}\".");
    }
}
