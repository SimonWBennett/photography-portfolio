<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('editorial_audits', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('actor_id');
            $table->string('event', 32);
            $table->string('target_type', 16);
            $table->unsignedBigInteger('target_id');
            $table->string('outcome', 16);
            $table->uuid('correlation_id')->index();
            $table->timestamp('previous_publication_at')->nullable();
            $table->timestamp('publication_at')->nullable();
            $table->timestamp('created_at')->index();
            $table->index(['target_type', 'target_id', 'created_at']);
        });

        Schema::table('permission_audits', function (Blueprint $table): void {
            $table->index(['operation', 'outcome', 'created_at', 'user_id'], 'permission_audits_alert_window_index');
        });
    }

    public function down(): void
    {
        Schema::table('permission_audits', function (Blueprint $table): void {
            $table->dropIndex('permission_audits_alert_window_index');
        });

        Schema::dropIfExists('editorial_audits');
    }
};
