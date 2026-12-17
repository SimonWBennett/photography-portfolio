<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Exception\SuspiciousOperationException;
use Symfony\Component\HttpFoundation\Response;

final class BrowserSecurity
{
    /** @param Closure(Request):Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $deployed = ! in_array(config('app.env'), ['local', 'testing'], true);
        $policy = $this->policy($deployed);

        if ($deployed && ! $this->hasCanonicalOrigin($request)) {
            $response = response('Bad Request', 400);
        } elseif ($deployed && Vite::isRunningHot()) {
            // Inertia SSR would otherwise send page props to the development server.
            $response = response('Service Unavailable', 503);
        } else {
            $response = $next($request);
        }

        $headers = $response->headers;
        $headers->set('Content-Security-Policy', $policy);
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'same-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), serial=(), display-capture=(), accelerometer=(), gyroscope=(), magnetometer=()');

        if ($deployed && $request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        if ($request->hasSession() || $response->isClientError() || $response->isServerError()) {
            $headers->set('Cache-Control', 'private, no-store');
        }

        return $response;
    }

    private function hasCanonicalOrigin(Request $request): bool
    {
        try {
            return $request->isSecure() && $request->getSchemeAndHttpHost() === rtrim(config('app.url'), '/');
        } catch (SuspiciousOperationException) {
            return false;
        }
    }

    private function policy(bool $deployed): string
    {
        $scripts = $fonts = $connections = "'self'";
        $styles = "'self' 'unsafe-inline'";

        $images = "'self' blob: data:";
        foreach (config('site-settings.markdownImageHosts', []) as $imageHost) {
            if (filter_var($imageHost, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
                $images .= ' https://'.$imageHost;
            }
        }

        $host = config('broadcasting.browser.host');
        $port = config('broadcasting.browser.port');
        $scheme = config('broadcasting.browser.scheme');
        if (is_string($host) && filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            && $port > 0 && $port <= 65535 && ($scheme === 'https' || (! $deployed && $scheme === 'http'))) {
            $connections .= ($scheme === 'https' ? ' wss://' : ' ws://').$host.':'.$port;
        }

        if (config('app.env') === 'local' && Vite::isRunningHot()) {
            $origin = trim((string) file_get_contents(Vite::hotFile()));
            if (preg_match('~^https?://[a-zA-Z0-9.-]+:\d{1,5}$~D', $origin)) {
                $scripts .= " {$origin} 'nonce-".Vite::useCspNonce()."'";
                $styles .= ' '.$origin;
                $fonts .= ' '.$origin;
                $connections .= ' '.$origin.' '.preg_replace('/^http/', 'ws', $origin);
            }
        }

        return implode('; ', [
            "default-src 'none'",
            "script-src {$scripts}",
            "script-src-attr 'none'",
            "style-src {$styles}",
            "img-src {$images}",
            "font-src {$fonts}",
            "connect-src {$connections}",
            "object-src 'none'",
            "frame-src 'none'",
            "frame-ancestors 'none'",
            "base-uri 'none'",
            "form-action 'self'",
            "worker-src 'none'",
        ]);
    }
}
