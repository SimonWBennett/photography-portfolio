<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('authentication_audits', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('event', 64);
            $table->string('outcome', 16);
            $table->timestamp('created_at')->index();
            $table->index(['user_id', 'created_at']);
            $table->index(['actor_id', 'created_at']);
            $table->index(['event', 'created_at']);
        });
        Schema::create('image_channel_state', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->unsignedBigInteger('generation');
        });
        DB::table('image_channel_state')->insert(['id' => 1, 'generation' => DB::table('users')->exists() ? 1 : 0]);
    }

    public function down(): void
    {
        Schema::dropIfExists('image_channel_state');
        Schema::dropIfExists('authentication_audits');
    }
};
