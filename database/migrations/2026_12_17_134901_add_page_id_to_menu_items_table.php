<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $table): void {
            $table->string('href')->nullable()->change();
            $table->foreignId('page_id')->nullable()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        $links = DB::table('menu_items')->join('pages', 'pages.id', '=', 'menu_items.page_id')
            ->select('menu_items.id', 'pages.slug', 'pages.deleted_at', 'pages.published_at')->get();

        foreach ($links as $link) {
            $attributes = ['href' => '/'.$link->slug];
            if ($link->deleted_at || ! $link->published_at || $link->published_at > now()->toDateTimeString() || strlen($link->slug) > 254) {
                $attributes = ['href' => '/', 'is_active' => false];
            }
            DB::table('menu_items')->where('id', $link->id)->update($attributes);
        }

        Schema::table('menu_items', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('page_id');
            $table->string('href')->nullable(false)->change();
        });
    }
};
