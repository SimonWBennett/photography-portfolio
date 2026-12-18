<?php

declare(strict_types=1);

use App\Http\Middleware\BrowserSecurity;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    config([
        'app.env' => 'production',
        'app.url' => 'https://portfolio.test',
        'app.debug' => false,
        'broadcasting.browser' => ['host' => 'updates.example.org', 'port' => 443, 'scheme' => 'https'],
        'site-settings.markdownImageHosts' => [],
        'trustedproxy.proxies' => ['192.0.2.1'],
    ]);
    config(['session' => require config_path('session.php')]);
});

function assertBrowserPolicy(TestResponse $response): void
{
    $response->assertHeaderMissing('Content-Security-Policy-Report-Only')
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000');

    $headers = $response->headers;
    expect($headers->all('X-Frame-Options'))->toBe(['DENY'])
        ->and($headers->all('X-Content-Type-Options'))->toBe(['nosniff'])
        ->and($headers->all('Referrer-Policy'))->toBe(['same-origin'])
        ->and($headers->all('Permissions-Policy'))->toBe(['camera=(), microphone=(), geolocation=(), payment=(), usb=(), serial=(), display-capture=(), accelerometer=(), gyroscope=(), magnetometer=()'])
        ->and($headers->all('Content-Security-Policy'))->toHaveCount(1)
        ->and(explode('; ', $headers->get('Content-Security-Policy')))->toEqualCanonicalizing([
            "default-src 'none'", "script-src 'self'", "script-src-attr 'none'", "style-src 'self' 'unsafe-inline'",
            "img-src 'self' blob: data:", "font-src 'self'", "connect-src 'self' wss://updates.example.org:443",
            "object-src 'none'", "frame-src 'none'", "frame-ancestors 'none'", "base-uri 'none'", "form-action 'self'", "worker-src 'none'",
        ]);
}

it('protects documents and redirects across session boundaries', function () {
    foreach (['/', '/login', '/forgot-password', '/reset-password/dummy?email=test@example.org'] as $path) {
        assertBrowserPolicy($this->get('https://portfolio.test'.$path)->assertOk()->assertHeader('Content-Type', 'text/html; charset=utf-8'));
    }
    assertBrowserPolicy($this->get('https://portfolio.test/admin')->assertRedirect('https://portfolio.test/login'));

    $this->actingAsAdmin()->withSession(['auth.password_confirmed_at' => time()]);
    foreach (['/admin', '/admin/settings/security', '/admin/settings/profile'] as $path) {
        assertBrowserPolicy($this->get('https://portfolio.test'.$path)->assertOk());
    }
});

it('prevents storage of sensitive Inertia props and rotates history after logout', function () {
    $this->actingAsAdmin()->withSession(['auth.password_confirmed_at' => time()]);
    $headers = ['X-Inertia' => 'true', 'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(request()) ?? ''];
    $response = $this->get('https://portfolio.test/admin/settings/security', $headers)
        ->assertOk()->assertHeader('Content-Type', 'application/json')->assertJsonPath('encryptHistory', true)
        ->assertJsonMissingPath('props.secretKey')->assertJsonMissingPath('props.recoveryCodes');
    assertBrowserPolicy($response);
    $this->post('https://portfolio.test/logout')->assertRedirect();
    $this->get('https://portfolio.test/', $headers)->assertOk()->assertJsonPath('clearHistory', true);
});

it('rejects browser access across origins including default API paths', function () {
    $headers = ['Origin' => 'https://other.invalid', 'Access-Control-Request-Method' => 'POST', 'Access-Control-Request-Headers' => 'X-XSRF-TOKEN'];
    foreach (['/login', '/api/missing', '/sanctum/csrf-cookie'] as $path) {
        foreach (['GET', 'OPTIONS'] as $method) {
            $this->json($method, 'https://portfolio.test'.$path, [], $headers)
                ->assertHeaderMissing('Access-Control-Allow-Origin')->assertHeaderMissing('Access-Control-Allow-Credentials')
                ->assertHeaderMissing('Access-Control-Allow-Methods')->assertHeaderMissing('Access-Control-Allow-Headers');
        }
    }
});

it('keeps validation, access failures and errors private without exposing exception details', function () {
    Route::get('/fixture/failure', fn () => throw new RuntimeException('private diagnostic'));
    assertBrowserPolicy($this->postJson('https://portfolio.test/login')->assertUnprocessable());
    assertBrowserPolicy($this->getJson('https://portfolio.test/user/two-factor-qr-code')->assertUnauthorized());
    assertBrowserPolicy($this->get('https://portfolio.test/no/such/page')->assertNotFound());
    assertBrowserPolicy($this->get('https://portfolio.test/fixture/failure')->assertServerError()->assertDontSee('private diagnostic'));
    assertBrowserPolicy($this->getJson('https://portfolio.test/fixture/failure')->assertInternalServerError()->assertExactJson(['message' => 'Server Error']));
    $this->actingAs(User::factory()->create());
    assertBrowserPolicy($this->getJson('https://portfolio.test/admin')->assertForbidden());
});

it('requires the configured HTTPS authority and trusts only the designated proxy', function () {
    $spoofed = ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'other.invalid', 'X-Forwarded-Port' => '1234'];
    $this->get('http://portfolio.test/admin', $spoofed)->assertBadRequest()
        ->assertHeaderMissing('Strict-Transport-Security')->assertHeaderMissing('Set-Cookie');
    foreach (['other.invalid', 'sub.portfolio.test', 'portfolio.test:9999'] as $host) {
        assertBrowserPolicy($this->get('https://'.$host.'/login')->assertBadRequest()->assertHeaderMissing('Set-Cookie'));
    }
    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.1']);
    assertBrowserPolicy($this->get('http://portfolio.test/admin', $spoofed)->assertRedirect('https://portfolio.test/login'));
});

it('sets host-only session cookies and accepts the readable CSRF cookie for login', function () {
    $user = User::factory()->create();
    $this->app['env'] = 'production';
    $this->freezeTime();
    $url = 'https://portfolio.test/login';
    $response = $this->get($url)->assertOk();
    foreach ([config('session.cookie') => true, 'XSRF-TOKEN' => false] as $name => $httpOnly) {
        $cookie = $response->getCookie($name, false);
        expect($cookie->isSecure())->toBeTrue()
            ->and($cookie->isHttpOnly())->toBe($httpOnly)
            ->and($cookie->getSameSite())->toBe('lax')
            ->and($cookie->getDomain())->toBeNull()
            ->and($cookie->getPath())->toBe('/')
            ->and($cookie->getExpiresTime())->toBe(now()->addMinutes(120)->timestamp);
    }
    $this->withCookie(config('session.cookie'), $response->getCookie(config('session.cookie'))->getValue());
    $credentials = ['email' => $user->email, 'password' => 'password'];
    $this->post($url, $credentials)->assertStatus(419);
    $this->post($url, $credentials, ['X-XSRF-TOKEN' => $response->getCookie('XSRF-TOKEN', false)->getValue()])->assertRedirect();
    $this->assertAuthenticatedAs($user);
});

it('allows reviewed external Markdown hosts for images alone', function () {
    config(['site-settings.markdownImageHosts' => ['images.example.org', '*', 'invalid; script-src https:', 'http://other.invalid']]);
    $response = $this->get('https://portfolio.test/blog')->assertOk();
    $policy = $response->headers->get('Content-Security-Policy');
    expect($policy)->toContain("img-src 'self' blob: data: https://images.example.org;")
        ->not->toContain('*', 'invalid')
        ->and(substr_count($policy, 'images.example.org'))->toBe(1);
});

it('keeps unconfigured and insecure socket origins out of production and leaves stateless caching alone', function () {
    Route::get('/fixture/cache', fn () => response('asset')->header('Cache-Control', 'public, max-age=3600'));
    foreach ([null, '*', 'dev.invalid'] as $host) {
        config(['broadcasting.browser.host' => $host, 'broadcasting.browser.scheme' => 'http']);
        $response = $this->get('https://portfolio.test/fixture/cache')->assertOk()->assertHeader('Cache-Control', 'max-age=3600, public');
        expect($response->headers->get('Content-Security-Policy'))->toContain("connect-src 'self';");
    }
});

it('authorises only local Vite refresh scripts with fresh matching nonces', function () {
    $file = tempnam(sys_get_temp_dir(), 'vite');
    try {
        file_put_contents($file, 'https://local.test:5173');
        Vite::useHotFile($file);
        assertBrowserPolicy($this->get('https://portfolio.test/')->assertServiceUnavailable()->assertDontSee('local.test'));
        config(['app.env' => 'local']);
        $this->get('http://local.test/')->assertOk()->assertDontSee('"encryptHistory":true', false)->assertHeaderMissing('Strict-Transport-Security');
        $nonces = [];
        foreach ([1, 2] as $visit) {
            $response = $this->get('https://local.test/')->assertOk()->assertHeaderMissing('Strict-Transport-Security');
            $policy = $response->headers->get('Content-Security-Policy');
            expect($policy)->toContain('wss://local.test:5173')->not->toContain('unsafe-eval');
            preg_match("~script-src 'self' https://local.test:5173 'nonce-([A-Za-z0-9]{40})'~", $policy, $match);
            $response->assertSee('<script type="module" nonce="'.$match[1].'">', false);
            $nonces[] = $match[1];
        }
        expect($nonces[0])->not->toBe($nonces[1]);
    } finally {
        unlink($file);
    }
});

it('returns 400 with security headers for a malformed host', function () {
    $request = Request::create('https://portfolio.test/login');
    $request->headers->set('Host', 'invalid host');
    $response = TestResponse::fromBaseResponse(app(BrowserSecurity::class)->handle(
        $request, fn () => $this->fail('Malformed hosts must not reach the application.'),
    ));
    assertBrowserPolicy($response->assertBadRequest()->assertHeaderMissing('Set-Cookie'));
});

it('returns a private JSON 500 for API failures even without an Accept header', function () {
    Route::get('/api/failure', fn () => throw new RuntimeException('private diagnostic'));

    assertBrowserPolicy($this->get('https://portfolio.test/api/failure')->assertInternalServerError()
        ->assertExactJson(['message' => 'Server Error']));
});
