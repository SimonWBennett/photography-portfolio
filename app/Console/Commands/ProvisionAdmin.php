<?php

namespace App\Console\Commands;

use App\Actions\Users\RecordPermissionsAction;
use App\Data\PermissionBitmap;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('app:provision-admin {id? : User ID, defaults to INITIAL_ADMIN_USER or INITIAL_ADMIN_ID} {--force : Skip confirmation for trusted deployments}')]
#[Description('Grant all active permissions to a trusted existing account')]
class ProvisionAdmin extends Command
{
    public function handle(RecordPermissionsAction $record): int
    {
        $id = $this->argument('id')
            ?? config('site-settings.initialAdminUser')
            ?? config('site-settings.initialAdminId');

        if ((! is_string($id) && ! is_int($id)) || ! preg_match('/\A[1-9][0-9]*\z/', (string) $id)) {
            $this->error('Provide a positive user ID or configure INITIAL_ADMIN_USER or INITIAL_ADMIN_ID.');

            return self::FAILURE;
        }

        $user = User::find($id);
        if (! $user) {
            $this->error("No user found with ID {$id}.");

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm("Grant all permissions to #{$user->id} ({$user->email})?")) {
            return self::FAILURE;
        }

        DB::transaction(function () use ($user, $record): void {
            $target = User::query()->whereKey($user->id)->where('email', $user->email)->lockForUpdate()->firstOrFail();
            $permissions = PermissionBitmap::administrator();
            if (! $target->permissions->equals($permissions)) {
                $record->handle($target, $permissions, 'provision');
            }
        }, 3);

        $this->info("User #{$user->id} has full access to all active areas.");

        return self::SUCCESS;
    }
}
