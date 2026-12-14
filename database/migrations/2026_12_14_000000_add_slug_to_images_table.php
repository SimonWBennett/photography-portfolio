<?php

use App\Support\TitleSlug;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('images', function (Blueprint $table) {
            $table->string('slug')->nullable();
        });

        $usedSlugs = [];
        $nextSuffixes = [];

        DB::table('images')->select('id', 'title')->chunkById(500, function ($images) use (&$usedSlugs, &$nextSuffixes) {
            foreach ($images as $image) {
                $base = TitleSlug::from($image->title);
                $base = $base === '' ? 'photo' : $base;
                $slug = $base;
                $nextSuffix = $nextSuffixes[$base] ?? 2;

                while (isset($usedSlugs[$slug])) {
                    $suffix = '-'.$nextSuffix;
                    $slug = rtrim(Str::substr($base, 0, 255 - strlen($suffix)), '-').$suffix;
                    $nextSuffix++;
                }

                DB::table('images')->where('id', $image->id)->update(['slug' => $slug]);
                $usedSlugs[$slug] = true;
                $nextSuffixes[$base] = $nextSuffix;
            }
        });

        Schema::table('images', function (Blueprint $table) {
            $table->string('slug')->change();
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('images', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
