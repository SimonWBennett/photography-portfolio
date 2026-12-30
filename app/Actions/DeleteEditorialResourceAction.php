<?php

namespace App\Actions;

use App\Models\BlogPost;
use App\Models\Image;
use App\Models\Page;
use App\Models\PhotoBook;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeleteEditorialResourceAction
{
    public function __construct(private RecordEditorialAuditAction $audit) {}

    public function handle(User $actor, BlogPost|Page|PhotoBook|Image $target): void
    {
        DB::transaction(function () use ($actor, $target): void {
            $locked = $target->newQuery()->whereKey($target->getKey())->lockForUpdate()->firstOrFail();
            if ($locked->delete()) {
                $this->audit->handle($actor, $locked, 'deleted');
            }
        });
    }
}
