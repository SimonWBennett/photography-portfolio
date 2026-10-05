<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * @phpstan-type MenuLink array{key: string, text: string, parent: string, order: int, href: string}
 * @phpstan-type MenuItem array{key: string, text: string, parent: string, order: int, href: string, children?: array<array-key, MenuLink>|Collection<array-key, MenuLink>}
 */
class AdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var array<array-key, MenuItem>|Collection<array-key, MenuItem> $cachedAdminMenu */
        $cachedAdminMenu = Cache::get(config('site-settings.adminMenuCacheKey'), []);
        $adminMenu = collect($cachedAdminMenu)->map(
            /** @param MenuItem $item */
            function (array $item) {
                $children = $item['children'] ?? [];

                return [
                    ...$item,
                    'children' => $children instanceof Collection
                        ? $children->values()->all()
                        : array_values($children),
                ];
            }
        )->values()->toArray();

        Inertia::share('adminMenu', $adminMenu);

        return $next($request);
    }
}
