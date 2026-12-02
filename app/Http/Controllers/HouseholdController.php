<?php

namespace App\Http\Controllers;

use App\Http\Middleware\ResolveHousehold;
use App\Models\Household;
use App\Models\Store;
use Illuminate\Http\Request;

class HouseholdController extends Controller
{
    public function settings()
    {
        $h = household();

        return view('settings', ['h' => $h, 'stores' => Store::active()->inCity($h->pref('city'))->get()]);
    }

    public function update(Request $request)
    {
        $h = household();
        $data = $request->validate(['name' => 'nullable|string|max:60', 'weekly_budget' => 'nullable|numeric|min:0|max:20000']);
        $h->update(['name' => $data['name'] ?? null, 'weekly_budget' => $data['weekly_budget'] ?: null]);
        if ($plan = $h->currentPlan()) $plan->update(['budget' => $h->weekly_budget]);

        return back()->with('toast', 'تم حفظ الإعدادات');
    }

    public function join(Request $request)
    {
        $code = strtoupper(trim((string) $request->input('code')));
        $h = Household::where('code', $code)->first();
        if (! $h) {
            return back()->withErrors(['code' => 'رمز العائلة غير صحيح'])->withInput();
        }
        ResolveHousehold::remember($h);

        return redirect()->route($h->onboarded && $h->currentPlan() ? 'plan' : 'start')->with('toast', 'انضممت إلى عائلة '.($h->name ?: $h->code));
    }

    public function leave()
    {
        cookie()->queue(cookie()->forget(ResolveHousehold::COOKIE));

        return redirect()->route('welcome');
    }
}
