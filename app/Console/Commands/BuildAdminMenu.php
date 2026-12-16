<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Cache;

#[Signature('app:build-admin-menu')]
#[Description('Builds the admin menu structure from the routes')]
class BuildAdminMenu extends Command
{
    public function handle(Router $router): void
    {
        // get and parse all of our admin routes for the menu
        $routes = collect($router->getRoutes()->getRoutesByName())
            ->map(function ($route) {
                if (
                    $route->getName() === null ||
                    str_starts_with($route->getName(), 'admin.') === false
                ) {
                    return null;
                }

                $metadata = $route->getMetaData();
                if (empty($metadata) === true) {
                    return null;
                }

                return [
                    'ability' => $metadata['ability'],
                    'key' => $metadata['key'],
                    'text' => $metadata['label'],
                    'parent' => $metadata['parent'] ?? 'top-level',
                    'order' => $metadata['order'],
                    'href' => route($route->getName(), absolute: false),
                ];
            })
            ->filter(fn ($route) => $route !== null)
            ->sortBy('order');

        // arrange the relationships
        $childItems = $routes->filter(fn ($route) => $route['parent'] !== 'top-level');
        $collatedMenuItems = $routes
            ->filter(fn ($route) => $route['parent'] === 'top-level')
            ->map(fn ($route) => [
                ...$route,
                'children' => $childItems->where('parent', $route['key'])->values()->all(),
            ])
            ->values()
            ->all();

        $cacheKey = config('site-settings.adminMenuCacheKey');
        Cache::forget($cacheKey);
        Cache::forever($cacheKey, $collatedMenuItems);
    }
}
