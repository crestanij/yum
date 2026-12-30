<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RecipeImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_photo_import_falls_back_cleanly_to_manual_side_by_side_when_no_api_key(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/import/photos', [
            'photos' => [UploadedFile::fake()->image('card.jpg', 600, 800)],
        ]);

        $response->assertRedirect('/recipes/create?draft=1');
        $pending = session('pending_recipe_import');
        $this->assertIsArray($pending);
        $this->assertSame('manual', $pending['mode']);
        $this->assertCount(1, $pending['photos']);

        $this->actingAs($user)->get('/recipes/create?draft=1')->assertOk();
    }

    public function test_photo_import_parses_structured_gemini_vision_response(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        AppSetting::setValue('ai.provider', 'gemini');
        AppSetting::setValue('ai.gemini.api_key', 'fake-gemini-key', encrypt: true);

        $mockJson = json_encode([
            'title' => 'Aunty Sue Lemon Cake',
            'description' => 'Light zesty loaf cake.',
            'category_suggestion' => 'Cakes',
            'source_suggestion' => 'Aunty Sue',
            'tags' => ['lemon', 'afternoon-tea'],
            'prep_minutes' => 15,
            'cook_minutes' => 45,
            'servings' => 8,
            'servings_unit' => 'slices',
            'oven_temp_c' => 180,
            'ingredients' => [
                ['quantity' => 1.5, 'quantity_text' => '1½', 'unit' => 'cup', 'name' => 'self-raising flour', 'note' => 'sifted'],
                ['quantity' => 2, 'quantity_text' => '2', 'unit' => null, 'name' => 'lemons', 'note' => 'zested and juiced'],
            ],
            'steps' => [
                ['instruction' => 'Cream butter and sugar until pale.', 'timer_minutes' => null],
                ['instruction' => 'Bake at 180°C for 45 minutes.', 'timer_minutes' => 45],
            ],
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    ['content' => ['parts' => [['text' => $mockJson]]]],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($user)->post('/import/photos', [
            'photos' => [UploadedFile::fake()->image('lemon-cake.jpg', 900, 1200)],
        ]);

        $response->assertRedirect('/recipes/create?draft=1');
        $pending = session('pending_recipe_import');
        $this->assertTrue($pending['extracted']);
        $this->assertSame('Aunty Sue Lemon Cake', $pending['draft']['title']);
        $this->assertSame('Aunty Sue', $pending['draft']['source_suggestion']);
        $this->assertSame(180, $pending['draft']['oven_temp_c']);
        $this->assertCount(2, $pending['draft']['ingredients']);
    }

    public function test_url_importer_parses_schema_org_recipe_and_blocks_ssrf(): void
    {
        $user = User::factory()->create();

        // SSRF block check
        $this->actingAs($user)
            ->post('/import/url', ['url' => 'http://127.0.0.1:8080/secret'])
            ->assertSessionHasErrors('url');

        $html = <<<'HTML'
<!doctype html><html><head>
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Recipe",
  "name": "Classic Banana Bread",
  "description": "Moist banana loaf.",
  "author": {"@type": "Person", "name": "Sam"},
  "prepTime": "PT15M",
  "cookTime": "PT1H",
  "recipeYield": "10 slices",
  "recipeCategory": "Bread",
  "keywords": "banana, loaf, breakfast",
  "recipeIngredient": ["3 ripe bananas, mashed", "1 1/2 cups plain flour"],
  "recipeInstructions": [
    {"@type": "HowToStep", "text": "Mash bananas and whisk in wet ingredients."},
    {"@type": "HowToStep", "text": "Bake for 60 minutes until skewer comes out clean."}
  ]
}
</script>
</head><body></body></html>
HTML;

        Http::fake([
            'https://example.com/banana-bread' => Http::response($html, 200),
        ]);

        $response = $this->actingAs($user)->post('/import/url', [
            'url' => 'https://example.com/banana-bread',
        ]);

        $response->assertRedirect('/recipes/create?draft=1');
        $pending = session('pending_recipe_import');
        $this->assertTrue($pending['extracted']);
        $this->assertSame('Classic Banana Bread', $pending['draft']['title']);
        $this->assertSame('Sam', $pending['draft']['source_suggestion']);
        $this->assertSame(15, $pending['draft']['prep_minutes']);
        $this->assertSame(60, $pending['draft']['cook_minutes']);
        $this->assertSame(60, $pending['draft']['steps'][1]['timer_minutes']);
    }
}
