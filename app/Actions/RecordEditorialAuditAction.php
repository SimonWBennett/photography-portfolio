<?php

namespace App\Actions;

use App\Models\BlogPost;
use App\Models\Image;
use App\Models\Page;
use App\Models\PhotoBook;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

final class RecordEditorialAuditAction
{
    public function handle(
        User $actor,
        BlogPost|Page|PhotoBook|Image $target,
        string $event,
        ?string $correlationId = null,
        ?CarbonImmutable $previousPublicationAt = null,
        ?CarbonImmutable $publicationAt = null,
    ): void {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Editorial audit writes require a transaction.');
        }

        DB::table('editorial_audits')->insert([
            'actor_id' => $actor->id,
            'event' => $event,
            'target_type' => match (true) {
                $target instanceof BlogPost => 'blog-post',
                $target instanceof Page => 'page',
                $target instanceof PhotoBook => 'photo-book',
                $target instanceof Image => 'photograph',
            },
            'target_id' => $target->getKey(),
            'outcome' => 'success',
            'correlation_id' => $correlationId ?? (string) Str::uuid(),
            'previous_publication_at' => $previousPublicationAt,
            'publication_at' => $publicationAt,
            'created_at' => now(),
        ]);
    }

    public function recordDatedPublication(User $actor, BlogPost|Page $target, ?CarbonImmutable $previous): void
    {
        $current = $target->published_at;
        if ($current?->getTimestamp() === $previous?->getTimestamp()) {
            return;
        }

        $now = now();
        $wasPublic = $previous?->lte($now) ?? false;
        $isPublic = $current?->lte($now) ?? false;
        $correlationId = (string) Str::uuid();

        if ($wasPublic !== $isPublic) {
            $this->handle($actor, $target, $isPublic ? 'published' : 'withdrawn', $correlationId, $previous, $current);
        }

        if ($previous?->gt($now) || $current?->gt($now)) {
            $this->handle($actor, $target, 'publication-schedule-changed', $correlationId, $previous, $current);
        }
    }
}
