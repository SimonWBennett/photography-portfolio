<?php

namespace App\Policies;

use App\Models\Page;
use App\Models\User;

class PagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('pages.read');
    }

    public function view(User $user, Page $page): bool
    {
        return $user->can('pages.read');
    }

    public function create(User $user): bool
    {
        return $user->can('pages.manage');
    }

    public function update(User $user, Page $page): bool
    {
        return $user->can('pages.manage');
    }

    public function delete(User $user, Page $page): bool
    {
        return $user->can('pages.manage');
    }
}
