<?php

namespace App\Console\Commands;

use App\Actions\Users\RevokeSessionsAction;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:recover-two-factor {id : Numeric user ID}')]
#[Description('Clear the authenticator and recovery codes and revoke every session')]
class RecoverTwoFactor extends Command
{
    public function handle(RevokeSessionsAction $revoke): int
    {
        $id = filter_var($this->argument('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $user = $id === false ? null : User::find($id);
        if (! $user) {
            $this->error('No account found for this user ID.');

            return self::FAILURE;
        }
        $this->line("Account #{$user->id} - {$user->name} ({$user->email})");
        if (! $this->confirm('Identity verified independently? Reset two-factor authentication and revoke all sessions?')) {
            return self::FAILURE;
        }
        $revoke->recoverTwoFactor($user);
        $this->info('All sessions revoked. A new authenticator must be confirmed after sign-in.');

        return self::SUCCESS;
    }
}
