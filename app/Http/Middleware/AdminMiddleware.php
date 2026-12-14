<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * @phpstan-type MenuLink array{key: string, text: string, parent: string, order: int, href: string}
 * @phpstan-type MenuItem array{key: string, text: string, parent: string, order: int, href: string, children?: iterable<array-key, MenuLink>}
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
        /** @var iterable<array-key, MenuItem> $cachedAdminMenu Older entries may contain collections at either level. */
        $cachedAdminMenu = Cache::get(config('site-settings.adminMenuCacheKey'), []);
        $adminMenu = array_map(
            static fn (array $item): array => [
                ...$item,
                'children' => iterator_to_array($item['children'] ?? [], preserve_keys: false),
            ],
            iterator_to_array($cachedAdminMenu, preserve_keys: false),
        );

        Inertia::share('adminMenu', $adminMenu);

        return $next($request);
    }
}
