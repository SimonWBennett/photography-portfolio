<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['blog_post_image' => 'blog_post_id', 'image_page' => 'page_id'] as $name => $owner) {
            Schema::create($name, function (Blueprint $table) use ($owner): void {
                $table->foreignId($owner)->constrained()->cascadeOnDelete();
                $table->foreignId('image_id')->constrained()->cascadeOnDelete();
                $table->primary([$owner, 'image_id']);
                $table->index('image_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_post_image');
        Schema::dropIfExists('image_page');
    }
};
