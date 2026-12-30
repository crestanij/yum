<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RecipeBookTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_search_filter_log_and_share_recipes(): void
    {
        Storage::fake('local');

        $user = User::factory()->create(['is_admin' => true]);
        $category = Category::query()->where('slug', 'biscuits-and-slices')->firstOrFail();

        $createResponse = $this->actingAs($user)->post('/recipes', [
            'title' => "Nana's Anzac Biscuits",
            'description' => 'Golden chewy oat biscuits.',
            'category_id' => $category->id,
            'source_name' => 'Nana Mary',
            'source_type' => 'family',
            'source_note' => 'Handwritten card from 1978',
            'tags' => ['oats', 'classic', 'baking'],
            'prep_minutes' => 10,
            'cook_minutes' => 15,
            'servings' => 24,
            'servings_unit' => 'biscuits',
            'oven_temp_c' => 170,
            'ingredients' => [
                ['quantity' => 1, 'quantity_text' => '1', 'unit' => 'cup', 'name' => 'rolled oats', 'note' => null],
                ['quantity' => 125, 'quantity_text' => '125', 'unit' => 'g', 'name' => 'butter', 'note' => 'melted'],
            ],
            'steps' => [
                ['instruction' => 'Mix dry ingredients together.', 'timer_minutes' => null],
                ['instruction' => 'Bake at 170°C for 15 minutes until golden.', 'timer_minutes' => 15],
            ],
            'tips' => 'Store in an airtight tin.',
            'cover_image' => UploadedFile::fake()->image('anzac.jpg', 800, 600),
        ]);

        $recipe = Recipe::query()->firstOrFail();
        $createResponse->assertRedirect("/recipes/{$recipe->id}");

        $this->assertSame(25, $recipe->total_minutes);
        $this->assertSame('Nana Mary', $recipe->source?->name);
        $this->assertCount(3, $recipe->tags);

        // Search by source name ("nana") and filter by category + source + tag
        $this->actingAs($user)
            ->get('/?q=nana&category=biscuits-and-slices&source=nana-mary&tag=oats')
            ->assertOk()
            ->assertSee("Nana's Anzac Biscuits", false);

        // Private media endpoint requires auth
        $this->assertNotNull($recipe->cover_image_path);
        $this->actingAs($user)->get('/media/'.$recipe->cover_image_path)->assertOk();

        // Log a cook ("I Made This")
        $this->actingAs($user)->post("/recipes/{$recipe->id}/logs", [
            'cooked_at' => '2026-12-20',
            'rating' => 5,
            'notes' => 'Baked 2 mins less for extra chewy centre!',
        ])->assertRedirect();

        $this->assertDatabaseHas('recipe_logs', [
            'recipe_id' => $recipe->id,
            'rating' => 5,
        ]);

        // Enable public read-only share link
        $this->actingAs($user)->post("/recipes/{$recipe->id}/share")->assertRedirect();
        $recipe->refresh();
        $this->assertNotNull($recipe->share_token);

        // Public guest can view shared card & its cover photo without signing in
        auth()->logout();
        $this->get("/s/{$recipe->share_token}")->assertOk()->assertSee("Nana's Anzac Biscuits", false);
        $this->get("/s/{$recipe->share_token}/media/{$recipe->cover_image_path}")->assertOk();

        // Disable share link -> 404
        $token = $recipe->share_token;
        $this->actingAs($user)->post("/recipes/{$recipe->id}/share")->assertRedirect();
        auth()->logout();
        $this->get("/s/{$token}")->assertNotFound();
    }
}
