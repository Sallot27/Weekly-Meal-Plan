<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RequireHousehold
{
    public function handle(Request $request, Closure $next)
    {
        $h = household();
        if (! $h || ! $h->onboarded || ! $h->currentPlan()) {
            return redirect()->route('welcome');
        }

        return $next($request);
    }
}
