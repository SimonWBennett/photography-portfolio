<?php

use App\Actions\Users\AccountSuspensionAction;
use App\Actions\Users\RevokeSessionsAction;
use App\Actions\Users\UpdatePermissionsAction;
use App\Data\PermissionBitmap;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\DB;

/** @param list<array{string,int,int}> $operations
 * @return array<int,bool>
 */
function raceSecurityOperations(string $schema, array $operations): array
{
    $batch = bin2hex(random_bytes(8));
    $size = count($operations);
    $jobs = [];
    foreach ($operations as [$operation, $actorId, $targetId]) {
        $jobs[] = static function () use ($schema, $operation, $actorId, $targetId, $size, $batch): bool {
            config(['auth.suspension_threshold' => 3, 'database.connections.race' => [...config('database.connections.mysql'), 'url' => null, 'database' => $schema]]);
            DB::setDefaultConnection('race');
            $actor = User::findOrFail($actorId);
            $target = User::findOrFail($targetId);
            DB::table('race_barrier')->insert(['batch' => $batch]);
            $deadline = microtime(true) + 12;
            while (DB::table('race_barrier')->where('batch', $batch)->count() < $size) {
                if (microtime(true) > $deadline) {
                    throw new RuntimeException('Worker barrier timed out');
                }
                usleep(10000);
            }
            try {
                if ($operation === 'login') {
                    return app(AccountSuspensionAction::class)->completeLogin($target);
                }
                match ($operation) {
                    'failure' => app(AccountSuspensionAction::class)->recordFailure($target),
                    'suspend' => app(AccountSuspensionAction::class)->handle($actor, $target, true),
                    'recover' => app(RevokeSessionsAction::class)->recoverTwoFactor($target),
                    'revoke' => app(RevokeSessionsAction::class)->handle($actor, $target),
                    default => app(UpdatePermissionsAction::class)->handle($actor, $target, PermissionBitmap::fromHex($operation)),
                };

                return true;
            } catch (AuthorizationException) {
                return false;
            }
        };
    }

    return Concurrency::driver('process')->run($jobs);
}

it('serialises competing account operations on an isolated MySQL schema', function () {
    $mysql = config('database.connections.mysql');
    expect($mysql['host'])->toBeIn(['127.0.0.1', 'localhost', '::1']);
    $schema = 'security_test_'.bin2hex(random_bytes(10));
    $original = DB::getDefaultConnection();
    config(['database.connections.race_server' => [...$mysql, 'database' => '', 'url' => null], 'database.connections.race' => [...$mysql, 'database' => $schema, 'url' => null]]);
    $server = DB::connection('race_server');
    $server->statement('CREATE DATABASE '.$schema);
    try {
        DB::setDefaultConnection('race');
        $this->artisan('migrate', ['--database' => 'race', '--force' => true, '--path' => [
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/2025_08_14_170933_add_two_factor_columns_to_users_table.php',
            'database/migrations/2026_12_16_132656_add_permissions_to_users_table.php',
            'database/migrations/2026_12_16_140739_add_suspension_to_users_table.php',
            'database/migrations/2026_12_16_142201_create_authentication_audits_table.php',
        ]])->assertSuccessful();
        DB::statement('CREATE TABLE race_barrier (batch CHAR(16)) ENGINE=InnoDB');
        expect(DB::selectOne("SELECT ENGINE AS engine FROM information_schema.tables WHERE table_schema = ? AND table_name = 'users'", [$schema])->engine)->toBe('InnoDB');
        $first = User::factory()->administrator()->withTwoFactor()->create();
        $second = User::factory()->administrator()->withTwoFactor()->create();
        $results = raceSecurityOperations($schema, [['00', $first->id, $second->id], ['00', $second->id, $first->id]]);
        expect(array_filter($results))->toHaveCount(1);
        $manager = $first->refresh()->hasAnyAdminAccess() ? $first : $second->refresh();
        expect($manager->can('permissions.manage'))->toBeTrue();

        $user = User::factory()->create();
        raceSecurityOperations($schema, [['40', $manager->id, $user->id], ['03', $manager->id, $user->id]]);
        $changes = DB::table('permission_audits')->where('user_id', $user->id)->orderBy('id')->get();
        expect($changes)->toHaveCount(2)->and($changes[1]->previous)->toBe($changes[0]->current)
            ->and($user->fresh()->permissions->hex())->toBe($changes[1]->current);

        foreach (['suspend', 'revoke', 'recover'] as $operation) {
            $target = User::factory()->withTwoFactor()->create();
            $results = raceSecurityOperations($schema, [[$operation, $manager->id, $target->id], ['login', $target->id, $target->id]]);
            expect($results[0])->toBeTrue()
                ->and(DB::table('authentication_audits')->where('user_id', $target->id)->where('event', 'login')->count())->toBe((int) $results[1]);
            expect($target->fresh()->session_version)->toBe(1)
                ->and(app(AccountSuspensionAction::class)->completeLogin($target))->toBeFalse();
        }
        $target = User::factory()->create(['failed_login_attempts' => 1]);
        $failure = ['failure', $target->id, $target->id];
        raceSecurityOperations($schema, [$failure, ['login', $target->id, $target->id]]);
        expect($target->fresh()->failed_login_attempts)->toBeIn([0, 1]);
        $target->failed_login_attempts = 0;
        $target->save();
        raceSecurityOperations($schema, [$failure, $failure, $failure]);
        expect($target->refresh()->failed_login_attempts)->toBe(3)->and($target->suspended)->toBeTrue();
    } finally {
        DB::setDefaultConnection($original);
        DB::purge('race');
        $server->statement('DROP DATABASE '.$schema);
    }
})->skip(fn () => getenv('RUN_MYSQL_SECURITY_TESTS') !== '1', 'Set RUN_MYSQL_SECURITY_TESTS=1 with local MySQL create/drop access.');
