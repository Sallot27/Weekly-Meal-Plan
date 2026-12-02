<?php

namespace App\Services;

use App\Models\Household;
use App\Models\MealPlan;
use App\Models\MealPlanItem;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\Store;
use App\Models\StorePrice;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * محرك التخطيط: يختار وصفات الأسبوع حسب تفضيلات العائلة،
 * يحسب سلة المشتريات بأسعار المتجر (مع تقريب العبوات)،
 * ويستبدل الوصفات المكلفة حتى تدخل الخطة ضمن الميزانية.
 */
class Planner
{
    /** @var Collection<int, Recipe> */
    protected Collection $recipes;

    /** @var array<int, array{price: float, effective: float, in_stock: bool}> */
    protected array $prices = [];

    /** @var Collection<int, Product> */
    protected Collection $products;

    protected array $prefs;

    protected int $portions;

    protected array $pantry = [];

    protected int $seed;

    public function __construct(protected Household $household, protected Store $store, ?array $prefs = null, ?int $seed = null)
    {
        $this->prefs = $prefs ?? ($household->prefs ?? []);
        $this->portions = max(1, (int) ceil(($this->prefs['adults'] ?? 2) + ($this->prefs['kids'] ?? 0) * 0.5));
        $this->seed = $seed ?? random_int(1, 999999);
        $this->products = Product::all()->keyBy('id');
        $this->recipes = Recipe::with('ingredients')->get()->keyBy('id');
        $this->pantry = Product::whereIn('key', $this->prefs['pantry'] ?? [])->pluck('id')->all();
        $this->prices = self::priceMap($store);
        foreach ($this->recipes as $r) {
            $this->fast[$r->id] = [max(1, $r->base_servings), $r->ingredients->map(fn ($i) => [$i->product_id, $i->quantity])->all()];
        }
        $this->pantrySet = array_flip($this->pantry);
        foreach ($this->products as $p) {
            $this->packOf[$p->id] = $p->pack_size;
            $this->costOf[$p->id] = $this->prices[$p->id]['effective'] ?? $p->base_price;
        }
    }

    protected array $fast = [];

    protected array $pantrySet = [];

    protected array $packOf = [];

    protected array $costOf = [];

    /** حساب سريع لإجمالي السلة فقط (يستخدم في تحسين الميزانية). */
    public function groceryTotal(array $slots): float
    {
        $need = [];
        foreach ($slots as $s) {
            if (! empty($s['is_leftover'])) continue;
            [$base, $ings] = $this->fast[$s['recipe_id']];
            $scale = $s['servings'] / $base;
            foreach ($ings as [$pid, $q]) {
                $need[$pid] = ($need[$pid] ?? 0) + $q * $scale;
            }
        }
        $total = 0;
        foreach ($need as $pid => $q) {
            if (isset($this->pantrySet[$pid])) continue;
            $total += max(1, (int) ceil($q / $this->packOf[$pid] - 0.08)) * $this->costOf[$pid];
        }

        return $total;
    }

    public static function priceMap(Store $store): array
    {
        $map = [];
        foreach (StorePrice::where('store_id', $store->id)->get() as $sp) {
            $map[$sp->product_id] = ['price' => $sp->price, 'effective' => $sp->effective(), 'in_stock' => $sp->in_stock];
        }

        return $map;
    }

    public function portions(): int
    {
        return $this->portions;
    }

    // ------------------------------------------------------------------ الفلترة

    protected array $candidateCache = [];

    public function candidates(string $meal): Collection
    {
        return $this->candidateCache[$meal] ??= $this->filterCandidates($meal);
    }

    protected function filterCandidates(string $meal): Collection
    {
        $appliances = $this->prefs['appliances'] ?? array_keys(config('maqadi.appliances'));
        $diet = $this->prefs['diet'] ?? 'none';
        $allergies = $this->prefs['allergies'] ?? [];
        [$dislikedProducts, $dislikedTags] = $this->dislikes();

        return $this->recipes->filter(function (Recipe $r) use ($meal, $appliances, $diet, $allergies, $dislikedProducts, $dislikedTags) {
            if (! in_array($meal, $r->meal_types)) return false;
            if (array_diff($r->appliances ?? [], $appliances)) return false;
            if ($diet !== 'none' && ! in_array($diet, $r->diet_flags ?? [])) return false;
            if (array_intersect($r->allergens ?? [], $allergies)) return false;
            if (array_intersect($r->tags ?? [], $dislikedTags)) return false;
            if ($r->ingredients->pluck('product_id')->intersect($dislikedProducts)->isNotEmpty()) return false;

            return true;
        })->values();
    }

    protected function dislikes(): array
    {
        $config = config('maqadi.dislikes');
        $keys = [];
        $tags = [];
        foreach ($this->prefs['dislikes'] ?? [] as $d) {
            if (! isset($config[$d])) continue;
            $keys = array_merge($keys, $config[$d]['products'] ?? []);
            if (isset($config[$d]['tag'])) $tags[] = $config[$d]['tag'];
        }

        return [Product::whereIn('key', $keys)->pluck('id')->all(), $tags];
    }

    // ------------------------------------------------------------------ التكلفة

    /** تكلفة تقريبية لوصفة (حصة من العبوة وليس العبوة كاملة). */
    public function recipeCost(Recipe $r, float $servings): float
    {
        $scale = $servings / max(1, $r->base_servings);
        $cost = 0;
        foreach ($r->ingredients as $ing) {
            if (in_array($ing->product_id, $this->pantry)) continue;
            $p = $this->products[$ing->product_id];
            $unitPrice = ($this->prices[$p->id]['effective'] ?? $p->base_price) / $p->pack_size;
            $cost += $ing->quantity * $scale * $unitPrice;
        }

        return $cost;
    }

    /**
     * @param  array<int, array{recipe_id:int, servings:float, is_leftover?:bool}>  $slots
     * @return array{items: array, total: float, savings: float, regular: float}
     */
    public function grocery(array $slots, ?array $prices = null): array
    {
        $prices ??= $this->prices;
        $need = [];
        $usedIn = [];
        foreach ($slots as $s) {
            if (! empty($s['is_leftover'])) continue;
            $r = $this->recipes[$s['recipe_id']];
            $scale = $s['servings'] / max(1, $r->base_servings);
            foreach ($r->ingredients as $ing) {
                $need[$ing->product_id] = ($need[$ing->product_id] ?? 0) + $ing->quantity * $scale;
                $usedIn[$ing->product_id][$r->id] = $r->name_ar;
            }
        }

        $items = [];
        $total = $savings = $regular = 0;
        foreach ($need as $pid => $qty) {
            $p = $this->products[$pid];
            $inPantry = in_array($pid, $this->pantry);
            $packs = max(1, (int) ceil($qty / $p->pack_size - 0.08));
            $pr = $prices[$pid] ?? ['price' => $p->base_price, 'effective' => $p->base_price, 'in_stock' => true];
            $line = $inPantry ? 0 : $packs * $pr['effective'];
            $lineRegular = $inPantry ? 0 : $packs * $pr['price'];
            $total += $line;
            $regular += $lineRegular;
            $savings += $lineRegular - $line;
            $items[$pid] = [
                'product' => $p, 'qty' => $qty, 'packs' => $packs, 'unit_price' => $pr['effective'], 'regular_price' => $pr['price'],
                'line' => round($line, 2), 'on_offer' => $pr['effective'] < $pr['price'], 'in_pantry' => $inPantry,
                'in_stock' => $pr['in_stock'], 'used_in' => array_values($usedIn[$pid]),
            ];
        }

        return ['items' => $items, 'total' => round($total, 2), 'savings' => round($savings, 2), 'regular' => round($regular, 2)];
    }

    // ------------------------------------------------------------------ بناء الخطة

    public function slotsTemplate(): array
    {
        $days = $this->prefs['days'] ?? [0, 1, 2, 3, 4, 5, 6];
        sort($days);
        $meals = $this->prefs['meals'] ?? ['breakfast', 'lunch', 'dinner'];
        $mealPrep = ! empty($this->prefs['meal_prep']);
        $slots = [];
        foreach ($meals as $meal) {
            $pairIndex = 0;
            foreach ($days as $i => $day) {
                $leftover = $mealPrep && in_array($meal, ['lunch', 'dinner']) && $pairIndex % 2 === 1;
                $slots[] = ['day' => $day, 'meal' => $meal, 'is_leftover' => $leftover, 'servings' => $this->portions, 'recipe_id' => null];
                $pairIndex++;
            }
        }

        return $slots;
    }

    /** يبني خطة الأسبوع؛ budget = null يعني بدون سقف. mode: balanced | cheapest */
    public function build(?float $budget, string $mode = 'balanced'): array
    {
        mt_srand($this->seed);
        $slots = $this->slotsTemplate();
        $vibes = $this->prefs['vibes'] ?? [];
        $kcalTarget = ! empty($this->prefs['calories']) ? (int) $this->prefs['calories'] : null;
        $mealsPerDay = max(1, count(array_diff($this->prefs['meals'] ?? ['breakfast', 'lunch', 'dinner'], ['snack'])));
        $uses = [];
        $basket = [];
        $lastDay = [];
        $candCache = [];

        foreach ($slots as $i => &$slot) {
            if ($slot['is_leftover']) {
                $prev = $slots[$i - 1];
                $slot['recipe_id'] = $prev['recipe_id'];
                continue;
            }
            $cands = $candCache[$slot['meal']] ??= $this->candidates($slot['meal']);
            if ($cands->isEmpty()) {
                $slot['recipe_id'] = null;
                continue;
            }
            $servings = $this->cookServings($slots, $i);
            $costs = $cands->mapWithKeys(fn ($r) => [$r->id => $this->recipeCost($r, $servings)]);
            $maxCost = max(1, $costs->max());

            $best = null;
            $bestScore = -INF;
            foreach ($cands as $r) {
                $score = mt_rand(0, 1000) / 1000 * 0.9;
                $score += count(array_intersect($r->vibes ?? [], $vibes)) * 0.45;
                $score -= ($uses[$r->id] ?? 0) * 2.2;
                if (($r->meal_types[0] ?? null) === $slot['meal']) $score += 0.7; // الوجبة الأساسية للوصفة
                if (($lastDay[$r->id] ?? -9) >= $slot['day'] - 1) $score -= 3;
                $score -= ($costs[$r->id] / $maxCost) * ($mode === 'cheapest' ? 4 : 0.8);
                if ($kcalTarget) {
                    $perMeal = $kcalTarget / $mealsPerDay;
                    $score -= min(1.5, abs($r->calories - $perMeal) / $perMeal);
                }
                $ids = $r->ingredients->pluck('product_id');
                $score += $ids->intersect(array_keys($basket))->count() / max(1, $ids->count()) * 0.6;
                $score += $ids->intersect($this->pantry)->count() / max(1, $ids->count()) * 0.3;
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $best = $r;
                }
            }
            $slot['recipe_id'] = $best->id;
            $slot['servings'] = $servings;
            $uses[$best->id] = ($uses[$best->id] ?? 0) + 1;
            $lastDay[$best->id] = $slot['day'];
            foreach ($best->ingredients as $ing) $basket[$ing->product_id] = true;
        }
        unset($slot);

        $slots = array_values(array_filter($slots, fn ($s) => $s['recipe_id']));
        if ($budget !== null) {
            $slots = $this->fitBudget($slots, $budget);
        }

        return $slots;
    }

    protected function cookServings(array $slots, int $i): float
    {
        $next = $slots[$i + 1] ?? null;
        $double = $next && $next['is_leftover'] && $next['meal'] === $slots[$i]['meal'];

        return $this->portions * ($double ? 2 : 1);
    }

    /** يستبدل الوجبات الأعلى تكلفة بأرخص بديل حتى تدخل السلة ضمن الميزانية. */
    public function fitBudget(array $slots, float $budget, int $maxSteps = 40): array
    {
        $guard = 0;
        while ($guard++ < $maxSteps) {
            $current = $this->groceryTotal($slots);
            if ($current <= $budget) break;

            $bestGain = 0;
            $bestMove = null;
            $used = array_count_values(array_column($slots, 'recipe_id'));
            foreach ($slots as $i => $slot) {
                if ($slot['is_leftover']) continue;
                foreach ($this->candidates($slot['meal']) as $r) {
                    if ($r->id === $slot['recipe_id'] || ($used[$r->id] ?? 0) >= 3) continue;
                    foreach ($slots as $o) {
                        if ($o['recipe_id'] === $r->id && $o['meal'] === $slot['meal'] && abs($o['day'] - $slot['day']) <= 1) continue 2;
                    }
                    $trial = $this->replace($slots, $i, $r->id);
                    $gain = $current - $this->groceryTotal($trial);
                    if ($gain > $bestGain + 0.01) {
                        $bestGain = $gain;
                        $bestMove = [$i, $r->id];
                    }
                }
            }
            if (! $bestMove) break;
            $slots = $this->replace($slots, ...$bestMove);
        }

        return $slots;
    }

    protected function replace(array $slots, int $i, int $recipeId): array
    {
        $slots[$i]['recipe_id'] = $recipeId;
        // وجبة البواقي التابعة تتغير معها
        if (isset($slots[$i + 1]) && $slots[$i + 1]['is_leftover'] && $slots[$i + 1]['meal'] === $slots[$i]['meal']) {
            $slots[$i + 1]['recipe_id'] = $recipeId;
        }

        return $slots;
    }

    /** تقدير الميزانية المطلوبة لشاشة "ميزانيتك الأسبوعية". */
    public function estimate(): array
    {
        $balanced = $this->build(null, 'balanced');
        $cheap = $this->fitBudget($this->build(null, 'cheapest'), 0, 12);
        $need = $this->grocery($balanced)['total'];
        $min = min($need, $this->grocery($cheap)['total']);
        $servings = count($balanced) * $this->portions;

        return [
            'need' => round($need), 'min' => round($min), 'servings' => $servings,
            'per_serving' => $servings ? round($need / $servings, 2) : 0,
            'meals' => count($balanced), 'portions' => $this->portions,
        ];
    }

    // ------------------------------------------------------------------ الحفظ

    public function createPlan(?float $budget): MealPlan
    {
        $slots = $this->build($budget);
        $g = $this->grocery($slots);

        return DB::transaction(function () use ($slots, $g, $budget) {
            $plan = MealPlan::create([
                'household_id' => $this->household->id, 'store_id' => $this->store->id,
                'week_start' => now()->startOfWeek(\Carbon\Carbon::SUNDAY)->toDateString(),
                'budget' => $budget, 'total_cost' => $g['total'], 'offer_savings' => $g['savings'], 'seed' => $this->seed, 'checked_items' => [],
            ]);
            foreach ($slots as $s) {
                $plan->items()->create(['recipe_id' => $s['recipe_id'], 'day' => $s['day'], 'meal_type' => $s['meal'], 'servings' => $s['servings'], 'is_leftover' => $s['is_leftover']]);
            }

            return $plan;
        });
    }

    public static function slotsFromPlan(MealPlan $plan): array
    {
        return $plan->items->map(fn (MealPlanItem $i) => ['id' => $i->id, 'day' => $i->day, 'meal' => $i->meal_type, 'recipe_id' => $i->recipe_id, 'servings' => $i->servings, 'is_leftover' => $i->is_leftover])->all();
    }

    public function refreshTotals(MealPlan $plan): MealPlan
    {
        $plan->load('items');
        $g = $this->grocery(self::slotsFromPlan($plan));
        $plan->update(['total_cost' => $g['total'], 'offer_savings' => $g['savings']]);

        return $plan;
    }

    /** يستبدل وجبة في الخطة ببديل مناسب للميزانية (أو بوصفة محددة). */
    public function swap(MealPlan $plan, MealPlanItem $item, ?int $recipeId = null): MealPlanItem
    {
        $plan->load('items');
        $slots = self::slotsFromPlan($plan);
        $index = collect($slots)->search(fn ($s) => $s['id'] === $item->id);
        if ($item->is_leftover && $index > 0) {
            $index--; // استبدال الطبخة الأصلية
        }
        $target = $slots[$index];

        if (! $recipeId) {
            $used = array_count_values(array_column($slots, 'recipe_id'));
            $budget = $plan->budget;
            mt_srand($this->seed + $item->id * 7 + time());
            $options = $this->candidates($target['meal'])
                ->reject(fn ($r) => $r->id === $target['recipe_id'])
                ->map(function ($r) use ($slots, $index, $used, $budget) {
                    $total = $this->groceryTotal($this->replace($slots, $index, $r->id));

                    return ['id' => $r->id, 'total' => $total, 'score' => mt_rand(0, 100) - ($used[$r->id] ?? 0) * 60 - ($budget && $total > $budget ? 500 : 0)];
                })->sortByDesc('score');
            $recipeId = $options->first()['id'] ?? $target['recipe_id'];
        }

        $ids = [$slots[$index]['id']];
        if (isset($slots[$index + 1]) && $slots[$index + 1]['is_leftover'] && $slots[$index + 1]['meal'] === $target['meal']) {
            $ids[] = $slots[$index + 1]['id'];
        }
        MealPlanItem::whereIn('id', $ids)->update(['recipe_id' => $recipeId, 'cooked_at' => null, 'rating' => null]);
        $this->refreshTotals($plan);

        return $item->fresh('recipe');
    }

    /** مقارنة إجمالي السلة في كل المتاجر المتاحة في مدينة العائلة. */
    public function compareStores(array $slots, ?string $city): array
    {
        $rows = [];
        foreach (Store::active()->inCity($city)->get() as $store) {
            $g = $this->grocery($slots, self::priceMap($store));
            $missing = collect($g['items'])->filter(fn ($i) => ! $i['in_stock'] && ! $i['in_pantry'])->count();
            $rows[] = ['store' => $store, 'total' => $g['total'], 'savings' => $g['savings'], 'missing' => $missing];
        }

        return collect($rows)->sortBy('total')->values()->all();
    }
}
