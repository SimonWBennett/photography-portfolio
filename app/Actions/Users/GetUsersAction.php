<?php

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class GetUsersAction
{
    /** @return Collection<int,User> */
    public function handle(): Collection
    {
        return User::query()->orderBy('name')->orderBy('id')->get(['id', 'name', 'email', 'email_verified_at', 'created_at', 'updated_at', 'permissions', 'suspended']);
    }
}
