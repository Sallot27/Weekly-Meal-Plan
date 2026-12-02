<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Recipe;
use Illuminate\Database\Seeder;
use RuntimeException;

class RecipeSeeder extends Seeder
{
    public function run(): void
    {
        $products = Product::all()->keyBy('key');

        foreach (require database_path('data/recipes.php') as $r) {
            [$kcal, $protein, $carbs, $fat] = $r['macros'];
            $tags = [];
            $allergens = [];
            foreach ($r['ing'] as $key => $qty) {
                $p = $products[$key] ?? throw new RuntimeException("منتج غير معروف: {$key} في {$r['slug']}");
                $tags = array_merge($tags, $p->tags ?? []);
                $allergens = array_merge($allergens, $p->allergens ?? []);
            }
            $tags = array_values(array_unique($tags));
            $allergens = array_values(array_unique($allergens));

            $vegetarian = ! array_intersect($tags, ['meat', 'poultry', 'fish', 'seafood', 'liver']);
            $diets = array_merge(['none'], $r['diets'] ?? []);
            if ($vegetarian) $diets[] = 'vegetarian';
            if ($vegetarian && ! array_intersect($tags, ['dairy', 'egg', 'honey'])) $diets[] = 'vegan';
            if ($carbs <= 15) $diets[] = 'keto';
            if ($kcal <= 450) $diets[] = 'healthy';
            if ($protein >= 38) $diets[] = 'high_protein';

            $recipe = Recipe::updateOrCreate(['slug' => $r['slug']], [
                'name_ar' => $r['name'], 'description' => $r['desc'] ?? null, 'meal_types' => $r['meals'],
                'prep_min' => $r['time'][0], 'cook_min' => $r['time'][1], 'base_servings' => 4,
                'calories' => $kcal, 'protein' => $protein, 'carbs' => $carbs, 'fat' => $fat,
                'emoji' => $r['emoji'], 'color' => $r['color'], 'cuisine' => $r['cuisine'] ?? null,
                'vibes' => $r['vibes'], 'appliances' => $r['appliances'], 'allergens' => $allergens,
                'diet_flags' => array_values(array_unique($diets)), 'tags' => $tags,
            ]);

            $recipe->ingredients()->delete();
            $i = 0;
            foreach ($r['ing'] as $key => $qty) {
                $recipe->ingredients()->create(['product_id' => $products[$key]->id, 'quantity' => $qty, 'position' => $i++]);
            }
            $recipe->steps()->delete();
            foreach ($r['steps'] as $n => [$section, $body, $timer, $keys]) {
                foreach ($keys as $k) {
                    isset($products[$k]) || throw new RuntimeException("منتج غير معروف في الخطوات: {$k} في {$r['slug']}");
                }
                $recipe->steps()->create(['position' => $n + 1, 'section' => $section, 'body' => $body, 'timer_min' => $timer, 'product_keys' => $keys]);
            }
        }
    }
}
