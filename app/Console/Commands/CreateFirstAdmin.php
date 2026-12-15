<?php

namespace App\Console\Commands;

use App\Actions\Fortify\CreateNewUser;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

#[Signature('app:create-first-admin')]
#[Description('Create the first administrator on an empty installation')]
class CreateFirstAdmin extends Command
{
    public function handle(CreateNewUser $createUser): int
    {
        if (User::query()->exists()) {
            $this->error('An account already exists. Add users through admin.');

            return self::FAILURE;
        }

        try {
            $createUser->create([
                'name' => $this->ask('Name'),
                'email' => Str::lower(trim((string) $this->ask('Email'))),
                'password' => $this->secret('Password'),
                'password_confirmation' => $this->secret('Confirm password'),
            ]);
        } catch (ValidationException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Administrator created. Sign in to set up two-factor authentication.');

        return self::SUCCESS;
    }
}
