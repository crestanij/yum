<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->string('icon', 64)->default('utensils');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('sources', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->string('type', 32)->default('family');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('recipes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('source_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->text('source_note')->nullable();
            $table->string('source_url', 2048)->nullable();
            $table->unsignedInteger('prep_minutes')->nullable();
            $table->unsignedInteger('cook_minutes')->nullable();
            $table->unsignedInteger('total_minutes')->nullable()->index();
            $table->decimal('servings', 8, 2)->nullable();
            $table->string('servings_unit', 64)->nullable();
            $table->unsignedInteger('oven_temp_c')->nullable();
            $table->json('ingredients');
            $table->json('steps');
            $table->text('tips')->nullable();
            $table->string('cover_image_path')->nullable();
            $table->boolean('is_favorite')->default(false)->index();
            $table->string('share_token', 64)->nullable()->unique();
            $table->text('search_text')->nullable();
            $table->timestamps();
        });

        Schema::create('recipe_tag', function (Blueprint $table) {
            $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['recipe_id', 'tag_id']);
        });

        Schema::create('recipe_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('kind', 32)->default('original_card');
            $table->string('caption')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('recipe_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->date('cooked_at');
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('notes')->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamps();
        });

        $now = now();
        $defaults = [
            ['name' => 'Biscuits & Slices', 'slug' => 'biscuits-and-slices', 'icon' => 'cookie', 'sort_order' => 10],
            ['name' => 'Cakes', 'slug' => 'cakes', 'icon' => 'cake-slice', 'sort_order' => 20],
            ['name' => 'Bread', 'slug' => 'bread', 'icon' => 'croissant', 'sort_order' => 30],
            ['name' => 'Desserts', 'slug' => 'desserts', 'icon' => 'ice-cream-bowl', 'sort_order' => 40],
            ['name' => 'Mains', 'slug' => 'mains', 'icon' => 'utensils', 'sort_order' => 50],
            ['name' => 'Breakfast', 'slug' => 'breakfast', 'icon' => 'egg-fried', 'sort_order' => 60],
            ['name' => 'Cocktails & Drinks', 'slug' => 'cocktails-and-drinks', 'icon' => 'martini', 'sort_order' => 70],
            ['name' => 'Salads & Sides', 'slug' => 'salads-and-sides', 'icon' => 'salad', 'sort_order' => 80],
            ['name' => 'Soups & Stews', 'slug' => 'soups-and-stews', 'icon' => 'soup', 'sort_order' => 90],
            ['name' => 'Snacks & Sauces', 'slug' => 'snacks-and-sauces', 'icon' => 'flame', 'sort_order' => 100],
        ];

        DB::table('categories')->insertOrIgnore(array_map(
            fn (array $row) => [...$row, 'created_at' => $now, 'updated_at' => $now],
            $defaults
        ));
    }

    public function down(): void
    {
        Schema::dropIfExists('recipe_logs');
        Schema::dropIfExists('recipe_photos');
        Schema::dropIfExists('recipe_tag');
        Schema::dropIfExists('recipes');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('sources');
        Schema::dropIfExists('categories');
    }
};
