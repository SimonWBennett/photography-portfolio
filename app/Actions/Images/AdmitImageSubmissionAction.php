<?php

namespace App\Actions\Images;

use App\Jobs\PerformImageConversionsJob;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

final class AdmitImageSubmissionAction
{
    /** Called as the first write in the transaction that stages and enqueues the image. */
    public function reserve(int $userId): void
    {
        // An UPDATE takes a row lock on MySQL and acquires SQLite's writer lock before any reads.
        if (DB::table('image_submission_lock')->where('id', 1)->increment('sequence') !== 1) {
            throw new LogicException('The image submission lock row is missing.');
        }

        $now = now()->getTimestampMs();
        $seconds = config()->integer('queue.image_processing.submission_interval');
        $lastAccepted = DB::table('image_submission_times')->where('user_id', $userId)->value('accepted_at');
        if ($lastAccepted !== null && $now - $lastAccepted < $seconds * 1000) {
            throw ValidationException::withMessages(['image' => "Wait {$seconds} seconds between image uploads or replacements."])->status(429);
        }

        $connection = config()->string('media-library.queue_connection_name');
        $driver = config()->string("queue.connections.{$connection}.driver");
        if ($driver === 'database') {
            $timeout = config()->integer('queue.image_processing.timeout');
            if ((config("queue.connections.{$connection}.connection") ?? DB::getDefaultConnection()) !== DB::getDefaultConnection()
                || $timeout < 1 || config()->integer("queue.connections.{$connection}.retry_after") <= $timeout) {
                throw new LogicException('Image processing requires the application database queue with retry_after greater than the job timeout.');
            }

            $jobs = DB::table(config()->string("queue.connections.{$connection}.table"))
                ->where('queue', config()->string("queue.connections.{$connection}.queue"));
            if ((clone $jobs)->where('payload->displayName', PerformImageConversionsJob::SUBMISSION_PREFIX.$userId)->count()
                >= config()->integer('queue.image_processing.per_user')) {
                throw ValidationException::withMessages(['image' => 'Your image processing queue is full. Try again when an image finishes.'])->status(429);
            }
            if ($jobs->where('payload->displayName', 'like', PerformImageConversionsJob::SUBMISSION_PREFIX.'%')->count()
                >= config()->integer('queue.image_processing.total')) {
                throw ValidationException::withMessages(['image' => 'The image processing queue is full. Try again shortly.'])->status(429);
            }
        } elseif ($driver !== 'sync' || ! app()->runningUnitTests()) {
            throw new LogicException('Image submissions require the database queue.');
        }
    }

    public function recordAcceptance(int $userId): void
    {
        DB::table('image_submission_times')->updateOrInsert(
            ['user_id' => $userId],
            ['accepted_at' => now()->getTimestampMs()],
        );
    }
}
