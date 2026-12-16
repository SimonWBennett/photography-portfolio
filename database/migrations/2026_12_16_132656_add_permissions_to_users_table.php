<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $id = config('site-settings.initialAdminId');
        $existing = DB::table('users')->exists();
        if ($existing && (! ctype_digit((string) $id) || ! DB::table('users')->where('id', $id)->exists())) {
            throw new RuntimeException('Set INITIAL_ADMIN_ID to a trusted existing user ID before migrating.');
        }
        Schema::table('users', function (Blueprint $table): void {
            $table->string('permissions', 64)->default('00');
        });
        Schema::create('permission_audits', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->string('operation');
            $table->string('previous', 64);
            $table->string('current', 64);
            $table->boolean('images_revoked')->index();
            $table->string('outcome');
            $table->timestamp('created_at');
        });
        if ($existing) {
            DB::transaction(function () use ($id): void {
                if (DB::table('users')->where('id', $id)->update(['permissions' => 'C3FF']) !== 1) {
                    throw new RuntimeException('Initial administrator no longer exists.');
                }
                DB::table('permission_audits')->insert(['user_id' => $id, 'operation' => 'migration', 'previous' => '00', 'current' => 'C3FF', 'images_revoked' => true, 'outcome' => 'success', 'created_at' => now()]);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_audits');
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('permissions');
        });
    }
};
