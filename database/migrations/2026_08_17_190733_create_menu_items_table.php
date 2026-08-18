<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->string('menu_name');
            $table->string('location');
            $table->string('text');
            $table->string('href');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('position');
            $table->timestamps();

            $table->index(['menu_name', 'location', 'is_active', 'position'], 'menu_items_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('menu_items');
    }
};
