<?php

namespace App\Actions\Users;

use App\Data\PermissionBitmap;
use App\Enums\PermissionArea;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use LogicException;

class RecordPermissionsAction
{
    public function handle(User $user, PermissionBitmap $next, string $operation, ?User $actor = null): void
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Permission writes require a transaction.');
        }
        $before = $user->permissions;
        $user->permissions = $next;
        $user->saveOrFail();
        DB::table('permission_audits')->insert([
            'actor_id' => $actor?->id,
            'user_id' => $user->id,
            'operation' => $operation,
            'previous' => $before->hex(),
            'current' => $next->hex(),
            'images_revoked' => $before->reads(PermissionArea::IMAGES) && ($user->suspended || ! $next->reads(PermissionArea::IMAGES)),
            'outcome' => 'success',
            'created_at' => now(),
        ]);
    }
}
