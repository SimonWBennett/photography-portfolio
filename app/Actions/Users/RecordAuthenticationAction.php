<?php

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class RecordAuthenticationAction
{
    public function handle(string $event, ?User $target, ?User $actor = null, bool $failed = false): void
    {
        DB::table('authentication_audits')->insert([
            'user_id' => $target?->id,
            'actor_id' => $actor?->id,
            'event' => $event,
            'outcome' => $failed ? 'failure' : 'success',
            'created_at' => now(),
        ]);
    }
}
