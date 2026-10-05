<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $cachedAdminMenu = Cache::get(config('site-settings.adminMenuCacheKey'), []);
        $adminMenu = collect($cachedAdminMenu)->map(
            function ($item) {
                return [
                    ...$item,
                    'children' => collect($item['children'] ?? [])->values()->all(),
                ];
            }
        )->values()->toArray();

        Inertia::share('adminMenu', $adminMenu);

        return $next($request);
    }
}
