<?php

namespace App\Actions\Users;

use App\Notifications\SecurityAuditAlert;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

final class SendSecurityAuditAlertsAction
{
    public function handle(): void
    {
        $destination = trim((string) config('auditing.alerts.email'));
        if ($destination === '') {
            return;
        }

        $now = now()->toImmutable();
        $denialWindow = max(1, (int) config('auditing.alerts.denial_window_minutes'));
        $denials = DB::table('authentication_audits')->where('event', 'like', 'denied.%')
            ->where('outcome', 'failure')
            ->whereNotNull('actor_id')
            ->whereBetween('created_at', [$now->subMinutes($denialWindow), $now])
            ->select('actor_id')
            ->selectRaw('COUNT(*) as event_count')
            ->groupBy('actor_id')
            ->havingRaw('COUNT(*) >= ?', [max(1, (int) config('auditing.alerts.denial_threshold'))])
            ->orderBy('actor_id')
            ->cursor();

        foreach ($denials as $denial) {
            $this->send($destination, 'authorisation-denials', (int) $denial->actor_id, (int) $denial->event_count, $denialWindow);
        }

        $suspensionWindow = max(1, (int) config('auditing.alerts.suspension_window_minutes'));
        $suspensions = DB::table('permission_audits')->whereIn('operation', ['suspend', 'failed-login-suspension'])
            ->where('outcome', 'success')
            ->whereBetween('created_at', [$now->subMinutes($suspensionWindow), $now])
            ->distinct()->count('user_id');

        if ($suspensions >= max(1, (int) config('auditing.alerts.suspension_threshold'))) {
            $this->send($destination, 'account-suspensions', null, $suspensions, $suspensionWindow);
        }
    }

    private function send(string $destination, string $condition, ?int $accountId, int $count, int $window): void
    {
        $scope = $accountId ?? 'application';
        $key = "security-audit-alert:$condition:$scope";
        $suppression = max(1, (int) config('auditing.alerts.suppression_minutes'));

        if (! Cache::add($key, true, now()->addMinutes($suppression))) {
            return;
        }

        try {
            Notification::route('mail', $destination)->notify(new SecurityAuditAlert($condition, $accountId, $count, $window));
        } catch (Throwable) {
            Log::warning('Security audit alert delivery failed.', ['condition' => $condition, 'account_id' => $accountId]);
        }
    }
}
