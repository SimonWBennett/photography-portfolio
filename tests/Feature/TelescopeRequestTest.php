<?php

use App\Providers\TelescopeServiceProvider;
use Illuminate\Support\Facades\Route;
use Laravel\Telescope\Telescope;
use Laravel\Telescope\Watchers\RequestWatcher;

it('redacts credentials and security headers from locally recorded requests', function () {
    $this->app['env'] = 'local';
    Route::post('/fixture/credentials', fn () => response()->noContent());
    $headers = Telescope::$hiddenRequestHeaders;
    $parameters = Telescope::$hiddenRequestParameters;
    $filters = Telescope::$filterUsing;
    $entries = Telescope::$entriesQueue;
    $recording = Telescope::$shouldRecord;

    try {
        Telescope::flushEntries();
        (new TelescopeServiceProvider($this->app))->register();
        (new RequestWatcher)->register($this->app);
        Telescope::startRecording(loadMonitoredTags: false);

        $this->postJson('/fixture/credentials', [
            'email' => 'member@example.org',
            '_token' => 'secret-form-token',
            'token' => 'secret-reset-token',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-confirmation',
            'current_password' => 'secret-current',
            'code' => 'secret-factor',
            'recovery_code' => 'secret-recovery',
        ], [
            'Authorization' => 'Bearer secret-access',
            'Cookie' => 'session=secret-session',
            'Referer' => 'https://example.org/reset/secret-link',
            'X-CSRF-Token' => 'secret-csrf',
            'X-XSRF-Token' => 'secret-xsrf',
        ])->assertNoContent();

        $record = collect(Telescope::$entriesQueue)->sole()->content;
        expect($record['payload']['email'])->toBe('member@example.org')
            ->and($record['headers']['content-type'])->toBe('application/json')
            ->and(json_encode($record, JSON_THROW_ON_ERROR))->not->toContain('secret-');
    } finally {
        Telescope::$shouldRecord = $recording;
        Telescope::$entriesQueue = $entries;
        Telescope::$hiddenRequestHeaders = $headers;
        Telescope::$hiddenRequestParameters = $parameters;
        Telescope::$filterUsing = $filters;
    }
});
