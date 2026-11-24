<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('photo_books', function (Blueprint $table) {
            $table->string('slug')->nullable();
        });

        $usedSlugs = [];
        $nextSuffixes = [];

        DB::table('photo_books')->select('id', 'title')->chunkById(500, function ($photoBooks) use (&$usedSlugs, &$nextSuffixes) {
            foreach ($photoBooks as $photoBook) {
                $slug = Str::slug($photoBook->title, dictionary: ['@' => 'at', '&' => 'and']);
                $base = rtrim(Str::substr($slug, 0, 255), '-');
                $base = $base === '' ? 'photo-book' : $base;
                $slug = $base;
                $nextSuffix = $nextSuffixes[$base] ?? 2;

                while (isset($usedSlugs[$slug])) {
                    $suffix = '-'.$nextSuffix;
                    $slug = rtrim(Str::substr($base, 0, 255 - strlen($suffix)), '-').$suffix;
                    $nextSuffix++;
                }

                DB::table('photo_books')->where('id', $photoBook->id)->update(['slug' => $slug]);
                $usedSlugs[$slug] = true;
                $nextSuffixes[$base] = $nextSuffix;
            }
        });

        Schema::table('photo_books', function (Blueprint $table) {
            $table->string('slug')->change();
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('photo_books', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
