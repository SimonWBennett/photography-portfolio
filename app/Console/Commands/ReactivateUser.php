<?php

namespace App\Console\Commands;

use App\Actions\Users\AccountSuspensionAction;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:reactivate-user {id}')]
#[Description('Restore login for a suspended account without changing its permissions')]
class ReactivateUser extends Command
{
    public function handle(AccountSuspensionAction $suspension): int
    {
        $id = (string) $this->argument('id');
        $user = ctype_digit($id) ? User::find($id) : null;
        if (! $user || ! $user->suspended) {
            $this->error('No suspended user found with that ID.');

            return self::FAILURE;
        }
        if (! $this->confirm("Reactivate #{$user->id} ({$user->email})?")) {
            return self::FAILURE;
        }
        $suspension->recover($user);
        $this->info("User #{$user->id} reactivated.");

        return self::SUCCESS;
    }
}
