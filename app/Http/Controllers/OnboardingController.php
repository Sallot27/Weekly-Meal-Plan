<?php

namespace App\Http\Controllers;

use App\Http\Middleware\ResolveHousehold;
use App\Models\Category;
use App\Models\Household;
use App\Models\Product;
use App\Models\Store;
use App\Services\Planner;
use Illuminate\Http\Request;

class OnboardingController extends Controller
{
    public function welcome()
    {
        $h = household();
        if ($h && $h->onboarded && $h->currentPlan()) {
            return redirect()->route('plan');
        }

        return view('welcome');
    }

    public function start()
    {
        $h = household();
        $stores = Store::active()->get()->map(fn (Store $s) => [
            'id' => $s->id, 'slug' => $s->slug, 'name' => $s->name_ar, 'type' => $s->typeLabel(), 'kind' => $s->type,
            'color' => $s->color, 'initials' => $s->initials, 'tagline' => $s->tagline, 'cities' => $s->cities,
            'factor' => $s->price_factor,
        ]);

        $pantry = Category::orderBy('sort')->with(['products' => fn ($q) => $q->orderByDesc('is_staple')])->get()->map(fn ($c) => [
            'slug' => $c->slug, 'name' => $c->name_ar, 'section' => $c->section,
            'products' => $c->products->map(fn (Product $p) => ['key' => $p->key, 'name' => $p->name_ar, 'emoji' => $p->emoji, 'staple' => $p->is_staple]),
        ]);

        $defaults = [
            'city' => 'riyadh', 'store_id' => null, 'adults' => 2, 'kids' => 2, 'meals' => ['breakfast', 'lunch', 'dinner'],
            'days' => [0, 1, 2, 3, 4, 5, 6], 'meal_prep' => false, 'appliances' => ['stove', 'oven', 'microwave'], 'diet' => 'none',
            'vibes' => [], 'calories' => null, 'protein' => null, 'allergies' => [], 'dislikes' => [], 'pantry' => [], 'budget' => null,
        ];
        $prefs = array_merge($defaults, $h?->prefs ?? []);
        $prefs['store_id'] = $h?->store_id ?? $prefs['store_id'];
        $prefs['budget'] = $h?->weekly_budget ?? $prefs['budget'];

        return view('onboarding', [
            'stores' => $stores, 'pantry' => $pantry, 'prefs' => $prefs, 'editing' => (bool) $h?->onboarded,
        ]);
    }

    public function estimate(Request $request)
    {
        $prefs = $this->clean($request->input('prefs', []));
        $store = Store::find($prefs['store_id']) ?? Store::active()->first();
        $household = household() ?? new Household(['prefs' => $prefs]);
        $planner = new Planner($household, $store, $prefs, 7);

        return response()->json($planner->estimate());
    }

    public function store(Request $request)
    {
        $prefs = $this->clean(json_decode($request->input('prefs', '{}'), true) ?: []);
        $store = Store::findOrFail($prefs['store_id']);
        $budget = ($prefs['budget'] ?? 0) > 0 ? max((float) config('maqadi.budget.min'), (float) $prefs['budget']) : null;

        $household = household() ?? Household::create([]);
        $household->update(['prefs' => $prefs, 'store_id' => $store->id, 'weekly_budget' => $budget, 'onboarded' => true]);
        ResolveHousehold::remember($household);

        (new Planner($household, $store))->createPlan($budget);

        return redirect()->route('generating');
    }

    public function generating()
    {
        return view('generating');
    }

    /** تنظيف وتحقق من مدخلات التفضيلات مقابل القيم المسموحة. */
    protected function clean(array $in): array
    {
        $only = fn ($v, array $allowed) => array_values(array_intersect((array) ($v ?? []), $allowed));
        $c = config('maqadi');
        $meals = $only($in['meals'] ?? [], array_keys($c['meals'])) ?: ['lunch'];
        $days = array_values(array_unique(array_map('intval', $only(array_map('strval', (array) ($in['days'] ?? [])), ['0', '1', '2', '3', '4', '5', '6'])))) ?: [0, 1, 2, 3, 4, 5, 6];

        return [
            'city' => array_key_exists($in['city'] ?? '', $c['cities']) ? $in['city'] : 'riyadh',
            'store_id' => (int) ($in['store_id'] ?? 0) ?: null,
            'adults' => min(20, max(1, (int) ($in['adults'] ?? 2))),
            'kids' => min(20, max(0, (int) ($in['kids'] ?? 0))),
            'meals' => $meals,
            'days' => $days,
            'meal_prep' => (bool) ($in['meal_prep'] ?? false),
            'appliances' => $only($in['appliances'] ?? [], array_keys($c['appliances'])),
            'diet' => array_key_exists($in['diet'] ?? '', $c['diets']) ? $in['diet'] : 'none',
            'vibes' => $only($in['vibes'] ?? [], array_keys($c['vibes'])),
            'calories' => ($k = (int) ($in['calories'] ?? 0)) >= 800 ? min($k, 5000) : null,
            'protein' => ($p = (int) ($in['protein'] ?? 0)) > 0 ? min($p, 400) : null,
            'allergies' => $only($in['allergies'] ?? [], array_keys($c['allergens'])),
            'dislikes' => $only($in['dislikes'] ?? [], array_keys($c['dislikes'])),
            'pantry' => $only($in['pantry'] ?? [], Product::pluck('key')->all()),
            'budget' => isset($in['budget']) ? (float) $in['budget'] : null,
        ];
    }
}
