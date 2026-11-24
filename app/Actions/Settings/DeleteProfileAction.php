<?php

namespace App\Actions\Settings;

use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Auth;

class DeleteProfileAction
{
    public function handle(User $user, Session $session): void
    {
        Auth::logout();

        $user->delete();

        $session->invalidate();
        $session->regenerateToken();
    }
}
