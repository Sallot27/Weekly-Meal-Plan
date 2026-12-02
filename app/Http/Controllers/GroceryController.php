<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\Planner;
use Illuminate\Http\Request;

class GroceryController extends Controller
{
    public function index()
    {
        $h = household();
        $plan = $h->currentPlan()->load(['items.recipe', 'store']);
        $planner = new Planner($h, $plan->store ?? $h->store, null, $plan->seed);
        $grocery = $planner->grocery(Planner::slotsFromPlan($plan));
        $categories = Category::orderBy('sort')->get()->keyBy('id');

        $groups = collect($grocery['items'])
            ->sortBy(fn ($i) => $i['product']->name_ar)
            ->groupBy(fn ($i) => $i['product']->category_id)
            ->sortBy(fn ($g, $cid) => $categories[$cid]->sort);

        $buy = collect($grocery['items'])->reject(fn ($i) => $i['in_pantry']);
        $share = "🛒 قائمة مقاضي الأسبوع — {$plan->store?->name_ar}\n\n".$buy->map(
            fn ($i) => "▫️ {$i['product']->name_ar} — {$i['packs']} × {$i['product']->pack_label}"
        )->implode("\n")."\n\nالإجمالي التقديري: ".sar($grocery['total']);

        return view('grocery', [
            'plan' => $plan, 'grocery' => $grocery, 'groups' => $groups, 'categories' => $categories,
            'checked' => $plan->checked_items ?? [], 'buyCount' => $buy->count(), 'share' => $share,
        ]);
    }

    public function toggle(Request $request)
    {
        $plan = household()->currentPlan();
        $id = $request->integer('product_id');
        $checked = collect($plan->checked_items ?? []);
        $checked = $checked->contains($id) ? $checked->reject(fn ($x) => $x == $id) : $checked->push($id);
        $plan->update(['checked_items' => $checked->values()->all()]);

        return response()->json(['checked' => $checked->values()]);
    }

    public function compare()
    {
        $h = household();
        $plan = $h->currentPlan()->load(['items', 'store']);
        $planner = new Planner($h, $plan->store ?? $h->store, null, $plan->seed);
        $rows = $planner->compareStores(Planner::slotsFromPlan($plan), $h->pref('city'));

        return view('compare', ['rows' => $rows, 'plan' => $plan, 'city' => config('maqadi.cities')[$h->pref('city')] ?? '']);
    }
}
