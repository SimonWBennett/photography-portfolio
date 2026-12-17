<?php

namespace App\Support;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Routing\Router;

#[Scoped]
final class PageSlugs
{
    /** Registration stays disabled, including POST requests which must return 404. */
    public const PATTERN = '(?!register$)[a-z0-9]+(?:-[a-z0-9]+)*';

    /** @var array<string, true> */
    private array $reserved = ['admin' => true, 'up' => true, 'build' => true, 'storage' => true, 'telescope' => true, 'create' => true];

    /** @var list<string> */
    private array $patterns = [];

    private bool $loaded = false;

    public function __construct(private readonly Router $router) {}

    private function loadRoutes(): void
    {
        foreach ($this->router->getRoutes()->getRoutes() as $route) {
            if ($route->isFallback || $route->named('photographs.show')) {
                continue;
            }

            $segment = explode('/', $route->uri(), 2)[0];
            if (str_contains($segment, '{')) {
                $this->patterns[] = $route->toSymfonyRoute()->compile()->getRegex();
            } else {
                $this->reserved[strtolower($segment)] = true;
            }
        }
    }

    public function reserved(string $slug): bool
    {
        if (! $this->loaded) {
            $this->loadRoutes();
            $this->loaded = true;
        }

        return strlen($slug) > 255
            || ! preg_match('/\A'.self::PATTERN.'\z/', $slug)
            || isset($this->reserved[$slug])
            || file_exists(public_path($slug))
            || array_any($this->patterns, fn (string $pattern): bool => preg_match($pattern, '/'.$slug) === 1);
    }
}
