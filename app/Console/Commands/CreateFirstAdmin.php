<?php

namespace App\Console\Commands;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Users\RecordPermissionsAction;
use App\Data\PermissionBitmap;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

#[Signature('app:create-first-admin')]
#[Description('Create the first administrator on an empty installation')]
class CreateFirstAdmin extends Command
{
    public function handle(CreateNewUser $createUser, RecordPermissionsAction $record): int
    {
        if (User::query()->exists()) {
            $this->error('An account already exists. Add users through admin.');

            return self::FAILURE;
        }

        try {
            $input = [
                'name' => $this->ask('Name'),
                'email' => Str::lower(trim((string) $this->ask('Email'))),
                'password' => $this->secret('Password'),
                'password_confirmation' => $this->secret('Confirm password'),
            ];
            DB::transaction(function () use ($input, $createUser, $record): void {
                $record->handle($createUser->create($input), PermissionBitmap::administrator(), 'bootstrap');
            });
        } catch (ValidationException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Administrator created. Sign in, verify your email and set up two-factor authentication.');

        return self::SUCCESS;
    }
}
