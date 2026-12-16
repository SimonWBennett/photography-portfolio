<?php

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
