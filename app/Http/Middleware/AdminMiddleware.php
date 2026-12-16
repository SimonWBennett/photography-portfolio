<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /** @param Closure(Request):Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var iterable<array-key,array{key:string,href:string,ability?:string,children?:iterable<array-key,array<string,mixed>>}> $menu */
        $menu = Cache::get(config('site-settings.adminMenuCacheKey'), []);
        $visible = static function (array $item) use ($request): bool {
            $ability = $item['ability'] ?? null;
            if (! $ability) {
                $route = app('router')->getRoutes()->getByName('admin.'.$item['key']) ?? app('router')->getRoutes()->getByName('admin.'.$item['key'].'.index');
                if (! $route || route($route->getName(), absolute: false) !== $item['href']) {
                    return false;
                }
                $ability = $route->getMetadata('ability');
            }

            return is_string($ability) && $request->user()?->can($ability);
        };
        $filtered = collect($menu)->filter($visible)->map(static fn (array $item): array => [
            ...$item,
            'children' => collect($item['children'] ?? [])->filter($visible)->values()->all(),
        ])->values()->all();
        Inertia::share('adminMenu', Inertia::always($filtered));

        return $next($request);
    }
}
