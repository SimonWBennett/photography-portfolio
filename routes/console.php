<?php

use App\Actions\Users\SendSecurityAuditAlertsAction;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function (): void {
    $cutoff = now()->subDays(90);
    do {
        $ids = DB::table('authentication_audits')->where('created_at', '<', $cutoff)->orderBy('id')->limit(1000)->pluck('id');
        DB::table('authentication_audits')->whereIn('id', $ids)->delete();
    } while ($ids->count() === 1000);
})->name('prune-authentication-audits')->daily()->withoutOverlapping();

Artisan::command('audit:prune-editorial', function (): void {
    $cutoff = now()->subDays(max(1, (int) config('auditing.editorial_retention_days')));
    do {
        $ids = DB::table('editorial_audits')->where('created_at', '<', $cutoff)->orderBy('id')->limit(1000)->pluck('id');
        DB::table('editorial_audits')->whereIn('id', $ids)->delete();
    } while ($ids->count() === 1000);
})->purpose('Prune expired editorial audit records');

Artisan::command('audit:send-security-alerts', function (SendSecurityAuditAlertsAction $alerts): void {
    $alerts->handle();
})->purpose('Evaluate recorded security events and send alerts');

Schedule::command('audit:prune-editorial')->daily()->withoutOverlapping();
Schedule::command('audit:send-security-alerts')->everyMinute()->withoutOverlapping();
