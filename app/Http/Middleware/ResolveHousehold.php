<?php

namespace App\Http\Middleware;

use App\Models\Household;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

/** يحدد عائلة الزائر من الكوكي (بدون تسجيل دخول) ويشاركها مع كل الصفحات. */
class ResolveHousehold
{
    public const COOKIE = 'maqadi_household';

    public function handle(Request $request, Closure $next)
    {
        $household = null;
        if ($uuid = $request->cookie(self::COOKIE)) {
            $household = Household::where('uuid', $uuid)->first();
        }
        if ($household) {
            app()->instance('household', $household);
        }
        View::share('household', $household);

        return $next($request);
    }

    public static function remember(Household $household)
    {
        cookie()->queue(cookie()->forever(self::COOKIE, $household->uuid));
    }
}
