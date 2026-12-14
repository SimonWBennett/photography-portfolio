<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('photo_books', function (Blueprint $table) {
            $table->boolean('published')->default(false);
        });

        DB::table('photo_books')->update(['published' => true]);
    }

    public function down(): void
    {
        Schema::table('photo_books', function (Blueprint $table) {
            $table->dropColumn('published');
        });
    }
};
