<?php

use App\Actions\Users\RecordAuthenticationAction;
use App\Models\User;
use App\Notifications\SecurityAuditAlert;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Testing\Fakes\NotificationFake;

beforeEach(function () {
    config(['auditing.alerts.email' => 'security@example.test']);
    $this->travelTo(now()->startOfMinute());
});

it('alerts at ten recorded denials for the actor within the observation window', function () {
    Notification::fake();
    $account = User::factory()->create();
    $other = User::factory()->create();
    $audit = app(RecordAuthenticationAction::class);

    $this->travel(-16)->minutes();
    $audit->handle('denied.admin.pages.update', null, $account, failed: true);
    $this->travel(1)->minutes();
    $audit->handle('denied.admin.pages.update', null, $account, failed: true);
    $this->travel(15)->minutes();

    foreach (range(1, 8) as $attempt) {
        $audit->handle('denied.admin.pages.update', $other, $account, failed: true);
    }
    $audit->handle('denied.admin.pages.update', $account, $other, failed: true);
    $audit->handle('password-failed', $account, $account, failed: true);

    $this->artisan('audit:send-security-alerts')->assertSuccessful();
    Notification::assertNothingSent();

    $audit->handle('denied.admin.photos.delete', null, $account, failed: true);
    $this->artisan('audit:send-security-alerts')->assertSuccessful();
    Notification::assertSentOnDemand(SecurityAuditAlert::class, fn ($alert, $channels, $notifiable) => $alert->condition === 'authorisation-denials' && $alert->accountId === $account->id
        && $alert->count === 10 && $alert->windowMinutes === 15 && $notifiable->routes === ['mail' => 'security@example.test']);
    Notification::assertCount(1);
    $this->assertDatabaseCount('authentication_audits', 13);
});

it('alerts only when three distinct suspension targets fall within the observation window', function () {
    Notification::fake();
    $entry = ['previous' => '00', 'current' => '00', 'images_revoked' => false, 'outcome' => 'success'];
    DB::table('permission_audits')->insert([
        [...$entry, 'user_id' => 1, 'operation' => 'failed-login-suspension', 'created_at' => now()],
        [...$entry, 'user_id' => 1, 'operation' => 'suspend', 'created_at' => now()],
        [...$entry, 'user_id' => 2, 'operation' => 'suspend', 'created_at' => now()->subMinutes(15)],
        [...$entry, 'user_id' => 3, 'operation' => 'suspend', 'created_at' => now()->subMinutes(16)],
        [...$entry, 'user_id' => 4, 'operation' => 'reactivate', 'created_at' => now()],
    ]);

    $this->artisan('audit:send-security-alerts')->assertSuccessful();
    Notification::assertNothingSent();

    DB::table('permission_audits')->insert([...$entry, 'user_id' => 3, 'operation' => 'suspend', 'created_at' => now()]);
    $this->artisan('audit:send-security-alerts')->assertSuccessful();
    $this->artisan('audit:send-security-alerts')->assertSuccessful();
    Notification::assertSentOnDemand(SecurityAuditAlert::class, fn ($alert) => $alert->condition === 'account-suspensions' && $alert->accountId === null && $alert->count === 3);
    Notification::assertCount(1);
    $this->assertDatabaseCount('permission_audits', 6);
});

it('suppresses by account until expiry and reserves the scope before notifying', function () {
    config(['auditing.alerts.denial_threshold' => 1, 'auditing.alerts.denial_window_minutes' => 90, 'cache.default' => 'database']);
    $fake = Mockery::mock(NotificationFake::class)->makePartial();
    Notification::swap($fake);
    $audit = app(RecordAuthenticationAction::class);
    $account = User::factory()->create();
    $other = User::factory()->create();
    $audit->handle('denied.admin.photos.delete', null, $account, failed: true);

    $fake->shouldReceive('send')->once()->andReturnUsing(function ($notifiable, $notification) use ($fake) {
        Artisan::call('audit:send-security-alerts');
        $fake->sendNow($notifiable, $notification);
    });
    $this->artisan('audit:send-security-alerts')->assertSuccessful();
    Notification::assertCount(1);

    $fake->shouldReceive('send')->twice()->passthru();
    $this->travel(59)->minutes();
    $audit->handle('denied.admin.photos.delete', null, $other, failed: true);
    $this->artisan('audit:send-security-alerts')->assertSuccessful();
    Notification::assertCount(2);

    $this->travel(1)->minute();
    $this->artisan('audit:send-security-alerts')->assertSuccessful();
    Notification::assertCount(3);
});

it('logs a delivery failure without exposing the destination or repeating the attempt during suppression', function () {
    config(['auditing.alerts.denial_threshold' => 1]);
    $account = User::factory()->create();
    app(RecordAuthenticationAction::class)->handle('denied.admin.photos.delete', null, $account, failed: true);
    $fake = Mockery::mock(NotificationFake::class)->makePartial();
    Notification::swap($fake);
    $fake->shouldReceive('send')->once()->andThrow(new RuntimeException('Private transport details'));
    Log::shouldReceive('warning')->once()->with('Security audit alert delivery failed.', [
        'condition' => 'authorisation-denials', 'account_id' => $account->id,
    ]);

    $this->artisan('audit:send-security-alerts')->assertSuccessful();
    $this->artisan('audit:send-security-alerts')->assertSuccessful();
    $this->assertDatabaseCount('authentication_audits', 1);
});

it('sends no alert when the destination is blank', function () {
    Notification::fake();
    config(['auditing.alerts.email' => '', 'auditing.alerts.denial_threshold' => 1]);
    $account = User::factory()->create();
    app(RecordAuthenticationAction::class)->handle('denied.admin.photos.delete', null, $account, failed: true);

    $this->artisan('audit:send-security-alerts')->assertSuccessful();
    Notification::assertNothingSent();
});
