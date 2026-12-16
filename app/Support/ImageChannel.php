<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class ImageChannel
{
    public static function rotate(): void
    {
        if (DB::table('image_channel_state')->where('id', 1)->increment('generation') !== 1) {
            throw new \RuntimeException('Image channel state missing.');
        }
    }

    public static function name(): string
    {
        $generation = DB::table('image_channel_state')->where('id', 1)->sole()->generation;
        $generation += DB::table('permission_audits')->where('images_revoked', true)->count();

        return $generation === 0 ? 'admin.images' : 'admin.images.'.$generation;
    }
}
