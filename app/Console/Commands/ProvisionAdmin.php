<?php

namespace App\Console\Commands;

use App\Actions\Users\RecordPermissionsAction;
use App\Data\PermissionBitmap;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('app:provision-admin {id}')]
#[Description('Grant all active permissions to a trusted existing account')]
class ProvisionAdmin extends Command
{
    public function handle(RecordPermissionsAction $record): int
    {
        $id = (string) $this->argument('id');
        $user = ctype_digit($id) ? User::find($id) : null;
        if (! $user || ! $this->confirm("Grant all permissions to #{$user->id} ({$user->email})?")) {
            return self::FAILURE;
        }
        DB::transaction(function () use ($user, $record): void {
            $target = User::query()->whereKey($user->id)->where('email', $user->email)->lockForUpdate()->firstOrFail();
            $record->handle($target, PermissionBitmap::administrator(), 'provision');
        }, 3);

        return self::SUCCESS;
    }
}
