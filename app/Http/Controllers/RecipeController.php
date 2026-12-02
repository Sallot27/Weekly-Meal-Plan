<?php

namespace App\Http\Controllers;

use App\Models\MealPlanItem;
use App\Models\Recipe;
use App\Services\Planner;
use Illuminate\Http\Request;

class RecipeController extends Controller
{
    public function index(Request $request)
    {
        $q = Recipe::query()->orderBy('name_ar');
        if ($meal = $request->query('meal')) $q->whereJsonContains('meal_types', $meal);
        if ($diet = $request->query('diet')) $q->whereJsonContains('diet_flags', $diet);
        if ($vibe = $request->query('vibe')) $q->whereJsonContains('vibes', $vibe);
        if ($s = trim((string) $request->query('q'))) $q->where(fn ($w) => $w->where('name_ar', 'like', "%{$s}%")->orWhere('description', 'like', "%{$s}%"));

        $h = household();
        $favorites = $h ? $h->favorites()->pluck('recipes.id')->all() : [];
        $costs = [];
        if ($h?->currentPlan()) {
            $planner = new Planner($h, $h->currentPlan()->store ?? $h->store);
            foreach ($q->clone()->with('ingredients')->get() as $r) {
                $costs[$r->id] = $planner->recipeCost($r, $planner->portions()) / $planner->portions();
            }
        }

        return view('recipes.index', ['recipes' => $q->get(), 'favorites' => $favorites, 'costs' => $costs]);
    }

    public function show(Request $request, Recipe $recipe)
    {
        $recipe->load(['ingredients.product', 'steps']);
        $h = household();
        $plan = $h?->currentPlan()?->load('items.recipe', 'store');
        $item = $plan && $request->query('item') ? $plan->items->firstWhere('id', (int) $request->query('item')) : null;
        $servings = $item?->servings ?? ($h ? $h->portions() : $recipe->base_servings);

        $prices = [];
        if ($plan) {
            $map = Planner::priceMap($plan->store ?? $h->store);
            foreach ($recipe->ingredients as $ing) {
                $p = $ing->product;
                $prices[$p->id] = ($map[$p->id]['effective'] ?? $p->base_price) / $p->pack_size;
            }
        }

        $products = $recipe->ingredients->mapWithKeys(fn ($i) => [$i->product->key => $i->product]);

        return view('recipes.show', [
            'recipe' => $recipe, 'item' => $item, 'servings' => $servings, 'plan' => $plan, 'unitPrices' => $prices,
            'isFavorite' => $h ? $h->favorites()->whereKey($recipe->id)->exists() : false, 'products' => $products,
            'sections' => $recipe->steps->groupBy('section'),
        ]);
    }

    public function favorite(Recipe $recipe)
    {
        $h = household();
        abort_unless($h, 403);
        $h->favorites()->toggle($recipe->id);

        return back();
    }

    public function favorites()
    {
        return view('favorites', ['recipes' => household()->favorites()->get()]);
    }
}
