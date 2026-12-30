<?php

use App\Actions\Images\ImageUploadAction;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** @return array<int,string> */
function raceImageSubmissions(string $schema, int $firstUser, int $secondUser, int $interval, int $total): array
{
    $batch = bin2hex(random_bytes(8));
    $operations = [];
    foreach ([$firstUser, $secondUser] as $position => $userId) {
        $operations[] = static function () use ($schema, $batch, $position, $userId, $interval, $total): string {
            config([
                'database.connections.image_race' => [...config('database.connections.mysql'), 'url' => null, 'database' => $schema],
                'queue.connections.database.connection' => 'image_race',
                'media-library.queue_connection_name' => 'database',
                'queue.image_processing.submission_interval' => $interval,
                'queue.image_processing.total' => $total,
                'filesystems.disks.photographs.root' => storage_path('framework/testing/disks/'.$schema),
            ]);
            DB::setDefaultConnection('image_race');
            DB::table('image_race_barrier')->insert(['batch' => $batch]);
            $deadline = microtime(true) + 12;
            while (DB::table('image_race_barrier')->where('batch', $batch)->count() < 2) {
                if (microtime(true) > $deadline) {
                    throw new RuntimeException('Worker barrier timed out');
                }
                usleep(10000);
            }

            try {
                app(ImageUploadAction::class)->stageImageFile(
                    UploadedFile::fake()->image('photo.jpg'), "{$batch}-{$position}", submittedBy: $userId,
                );

                return 'accepted';
            } catch (ValidationException $exception) {
                return $exception->errors()['image'][0];
            }
        };
    }

    return Concurrency::driver('process')->run($operations);
}

it('serialises same-user rate limits and cross-user capacity on a dedicated MySQL schema', function () {
    $mysql = config('database.connections.mysql');
    expect($mysql['host'])->toBeIn(['127.0.0.1', 'localhost', '::1']);
    $schema = 'image_test_'.bin2hex(random_bytes(10));
    $original = DB::getDefaultConnection();
    $originalTelescopeConnection = config('telescope.storage.database.connection');
    config([
        'database.connections.image_race_server' => [...$mysql, 'database' => '', 'url' => null],
        'database.connections.image_race' => [...$mysql, 'database' => $schema, 'url' => null],
    ]);
    $server = DB::connection('image_race_server');
    $server->statement('CREATE DATABASE '.$schema);
    try {
        DB::setDefaultConnection('image_race');
        config(['telescope.storage.database.connection' => 'image_race']);
        $this->artisan('migrate', ['--database' => 'image_race', '--force' => true])->assertSuccessful();
        DB::statement('CREATE TABLE image_race_barrier (batch CHAR(16)) ENGINE=InnoDB');
        foreach (['image_submission_lock', 'image_submission_times', 'jobs'] as $table) {
            expect(DB::selectOne('SELECT ENGINE AS engine FROM information_schema.tables WHERE table_schema = ? AND table_name = ?', [$schema, $table])->engine)
                ->toBe('InnoDB');
        }
        $first = User::factory()->create();
        $second = User::factory()->create();
        expect(raceImageSubmissions($schema, $first->id, $first->id, 60, 25))
            ->toEqualCanonicalizing(['accepted', 'Wait 60 seconds between image uploads or replacements.']);
        $this->assertDatabaseCount('jobs', 1);

        expect(raceImageSubmissions($schema, $first->id, $second->id, 0, 2))
            ->toEqualCanonicalizing(['accepted', 'The image processing queue is full. Try again shortly.']);
        $this->assertDatabaseCount('jobs', 2);
        $this->assertDatabaseCount('images', 2);
        $this->assertDatabaseCount('media', 2);
    } finally {
        DB::setDefaultConnection($original);
        config(['telescope.storage.database.connection' => $originalTelescopeConnection]);
        DB::purge('image_race');
        $server->statement('DROP DATABASE '.$schema);
        Storage::build(['driver' => 'local', 'root' => storage_path('framework/testing/disks')])->deleteDirectory($schema);
    }
})->skip(fn () => getenv('RUN_MYSQL_SECURITY_TESTS') !== '1', 'Set RUN_MYSQL_SECURITY_TESTS=1 with local MySQL create/drop access.');
