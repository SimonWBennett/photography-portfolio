<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('image_photo_book', function (Blueprint $table) {
            $table->foreignId('photo_book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('image_id')->constrained()->cascadeOnDelete();
            $table->primary(['photo_book_id', 'image_id']);
            $table->index('image_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('image_photo_book');
    }
};
