<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name_ar');
            $table->string('name_en');
            $table->string('type')->default('hyper'); // hyper | super | baqala
            $table->string('color', 20)->default('#16a34a');
            $table->string('initials', 4)->nullable();
            $table->decimal('price_factor', 5, 3)->default(1);
            $table->json('cities');
            $table->string('tagline')->nullable();
            $table->boolean('has_delivery')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name_ar');
            $table->string('emoji', 16)->nullable();
            $table->string('section')->default('fridge'); // fridge | pantry | fresh | freezer
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('name_ar');
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('unit', 8); // g | ml | pcs
            $table->decimal('pack_size', 10, 2);
            $table->string('pack_label');
            $table->decimal('base_price', 10, 2);
            $table->string('emoji', 16)->nullable();
            $table->json('tags')->nullable();       // meat, poultry, fish, seafood, dairy, egg, honey, spicy, liver
            $table->json('allergens')->nullable();  // dairy, gluten, eggs, tree_nuts, peanuts, fish, shellfish, soy, sesame
            $table->boolean('is_staple')->default(false); // usually in the pantry
            $table->timestamps();
        });

        Schema::create('store_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->decimal('price', 10, 2);
            $table->decimal('offer_price', 10, 2)->nullable();
            $table->date('offer_ends_at')->nullable();
            $table->boolean('in_stock')->default(true);
            $table->timestamps();
            $table->unique(['store_id', 'product_id']);
        });

        Schema::create('recipes', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name_ar');
            $table->text('description')->nullable();
            $table->json('meal_types');  // breakfast | lunch | dinner | snack
            $table->unsignedSmallInteger('prep_min')->default(10);
            $table->unsignedSmallInteger('cook_min')->default(20);
            $table->unsignedSmallInteger('base_servings')->default(4);
            $table->unsignedSmallInteger('calories');
            $table->unsignedSmallInteger('protein');
            $table->unsignedSmallInteger('carbs');
            $table->unsignedSmallInteger('fat');
            $table->string('emoji', 16)->nullable();
            $table->string('color', 20)->default('#fde68a');
            $table->string('cuisine')->nullable();
            $table->json('vibes')->nullable();
            $table->json('appliances')->nullable();
            $table->json('allergens')->nullable();   // computed from ingredients
            $table->json('diet_flags')->nullable();  // computed: vegetarian, vegan, keto, healthy, high_protein, mediterranean
            $table->json('tags')->nullable();        // computed union of ingredient tags
            $table->timestamps();
        });

        Schema::create('recipe_ingredients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->decimal('quantity', 10, 2); // in product unit, for base_servings
            $table->string('note')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
        });

        Schema::create('recipe_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('section')->default('cook'); // prep | cook | serve
            $table->text('body');
            $table->unsignedSmallInteger('timer_min')->nullable();
            $table->json('product_keys')->nullable();
        });

        Schema::create('households', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('code', 8)->unique();
            $table->string('name')->nullable();
            $table->foreignId('store_id')->nullable()->constrained()->nullOnDelete();
            $table->json('prefs')->nullable();
            $table->decimal('weekly_budget', 10, 2)->nullable();
            $table->boolean('onboarded')->default(false);
            $table->timestamps();
        });

        Schema::create('meal_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_id')->nullable()->constrained()->nullOnDelete();
            $table->date('week_start');
            $table->decimal('budget', 10, 2)->nullable();
            $table->decimal('total_cost', 10, 2)->default(0);
            $table->decimal('offer_savings', 10, 2)->default(0);
            $table->unsignedInteger('seed')->default(1);
            $table->string('status')->default('draft'); // draft | confirmed
            $table->json('checked_items')->nullable();
            $table->timestamps();
        });

        Schema::create('meal_plan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meal_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day');      // 0 = الأحد ... 6 = السبت
            $table->string('meal_type');
            $table->decimal('servings', 6, 2);
            $table->boolean('is_leftover')->default(false);
            $table->timestamp('cooked_at')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->timestamps();
        });

        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['household_id', 'recipe_id']);
        });
    }

    public function down(): void
    {
        foreach (['favorites', 'meal_plan_items', 'meal_plans', 'households', 'recipe_steps', 'recipe_ingredients', 'recipes', 'store_prices', 'products', 'categories', 'stores'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
