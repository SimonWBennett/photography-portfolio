<?php

namespace App\Http\Middleware;

use App\Actions\General\GetMenuAction;
use App\Enums\MenuLocation;
use App\Http\Resources\UserResource;
use App\Providers\AuthorizationServiceProvider;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    public function __construct(
        private readonly GetMenuAction $getMenu
    ) {}

    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        // Web Crypto is unavailable on plain HTTP development domains.
        Inertia::encryptHistory($request->isSecure() || in_array($request->getHost(), ['localhost', '127.0.0.1', '[::1]'], true));

        // A fresh or invalidated session must not decrypt the previous session's pages.
        if (! $request->session()->has('history_initialized')) {
            Inertia::clearHistory();
            $request->session()->put('history_initialized', true);
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => Inertia::always(fn () => [
                'abilities' => AuthorizationServiceProvider::abilities($user),
                'user' => $user === null ? null : UserResource::make($user)->resolve($request),
            ]),
            'site' => fn () => [
                'logo' => config('site-settings.logo'),
                'mainNavigation' => $request->routeIs('admin.*') && ! $request->is('admin/settings*') ? [] : $this->getMenu->handle(
                    'main',
                    MenuLocation::Header
                ),
            ],
        ];
    }
}
