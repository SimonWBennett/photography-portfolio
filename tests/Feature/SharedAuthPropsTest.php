<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('shares a null user for guests and an explicit profile for signed-in users', function () {
    $this->withoutVite();

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.user', null));

    $user = User::factory()->withTwoFactor()->create();

    $this->actingAs($user)->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.user', [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'email_verified_at' => $user->email_verified_at?->toJSON(),
            'created_at' => $user->created_at?->toJSON(),
            'updated_at' => $user->updated_at?->toJSON(),
        ]));
});
