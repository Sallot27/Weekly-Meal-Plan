<?php

namespace App\Http\Controllers;

use App\Models\MealPlanItem;
use App\Models\Recipe;
use App\Models\Store;
use App\Services\Planner;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    protected function planner(?Store $store = null): Planner
    {
        $h = household();
        $plan = $h->currentPlan();

        return new Planner($h, $store ?? $plan->store ?? $h->store, null, $plan->seed);
    }

    public function show()
    {
        $h = household();
        $plan = $h->currentPlan()->load(['items.recipe', 'store']);
        $planner = $this->planner();
        $grocery = $planner->grocery(Planner::slotsFromPlan($plan));
        $items = $plan->items;
        $cooked = $items->whereNotNull('cooked_at')->count();
        $days = $items->groupBy('day');
        $servings = $items->sum('servings') / max(1, $items->where('is_leftover', false)->count()) * $items->count();
        $kcalPerDay = $items->groupBy('day')->map(fn ($d) => $d->sum(fn ($i) => $i->recipe->calories))->avg();

        return view('plan', [
            'plan' => $plan, 'days' => $days, 'grocery' => $grocery, 'cooked' => $cooked,
            'perServing' => $grocery['total'] / max(1, $items->count() * $planner->portions()),
            'kcalPerDay' => (int) $kcalPerDay, 'portions' => $planner->portions(),
            'missingMeals' => array_values(array_diff($h->pref('meals', []), $items->pluck('meal_type')->unique()->all())),
            'itemCount' => collect($grocery['items'])->reject(fn ($i) => $i['in_pantry'])->count(),
        ]);
    }

    public function swap(Request $request, MealPlanItem $item)
    {
        $plan = household()->currentPlan();
        abort_unless($item->meal_plan_id === $plan->id, 404);
        $item = $this->planner()->swap($plan, $item);

        return redirect()->to(route('plan').'#item-'.$item->id)
            ->with('toast', 'تم استبدال الوجبة بـ «'.$item->recipe->name_ar.'»');
    }

    public function replace(Request $request, Recipe $recipe)
    {
        $plan = household()->currentPlan();
        $data = $request->validate(['item_id' => 'required|integer']);
        $item = $plan->items()->findOrFail($data['item_id']);
        $this->planner()->swap($plan, $item, $recipe->id);

        return redirect()->to(route('plan').'#item-'.$item->id)->with('toast', 'تمت إضافة «'.$recipe->name_ar.'» إلى خطتك');
    }

    public function confirm()
    {
        household()->currentPlan()->update(['status' => 'confirmed']);

        return redirect()->route('grocery')->with('toast', 'تم اعتماد خطة الأسبوع 🎉');
    }

    public function regenerate()
    {
        $h = household();
        $old = $h->currentPlan();
        (new Planner($h, $old->store ?? $h->store))->createPlan($h->weekly_budget);

        return redirect()->route('generating');
    }

    public function changeStore(Request $request)
    {
        $store = Store::active()->findOrFail($request->integer('store_id'));
        $h = household();
        $plan = $h->currentPlan();
        $h->update(['store_id' => $store->id]);
        $plan->update(['store_id' => $store->id]);
        $this->planner($store)->refreshTotals($plan);

        return redirect()->route('grocery')->with('toast', 'تم نقل سلتك إلى '.$store->name_ar);
    }

    public function cooked(Request $request, MealPlanItem $item)
    {
        abort_unless($item->meal_plan_id === household()->currentPlan()->id, 404);
        $rating = $request->integer('rating') ?: null;
        $item->update([
            'cooked_at' => $request->boolean('cooked') ? ($item->cooked_at ?? now()) : null,
            'rating' => $rating ? min(5, max(1, $rating)) : $item->rating,
        ]);

        return $request->expectsJson() ? response()->json(['ok' => true]) : back();
    }
}
