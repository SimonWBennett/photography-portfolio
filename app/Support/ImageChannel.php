<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class ImageChannel
{
    public static function name(): string
    {
        $generation = DB::table('permission_audits')->where('images_revoked', true)->count();

        return $generation === 0 ? 'admin.images' : 'admin.images.'.$generation;
    }
}
