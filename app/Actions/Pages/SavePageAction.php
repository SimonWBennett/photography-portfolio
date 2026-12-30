<?php

namespace App\Actions\Pages;

use App\Actions\RecordEditorialAuditAction;
use App\Data\PageData;
use App\Models\Page;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SavePageAction
{
    public function __construct(private RecordEditorialAuditAction $audit) {}

    public function handle(Page $page, PageData $data, ?User $actor = null, bool $preservePublication = false): Page
    {
        try {
            return DB::transaction(function () use ($page, $data, $actor, $preservePublication): Page {
                if ($page->exists) {
                    $page = Page::query()->whereKey($page->getKey())->lockForUpdate()->firstOrFail();
                }

                $previous = $page->published_at;
                $page->fill([
                    'title' => $data->title,
                    'slug' => $data->slug,
                    'body' => $data->body,
                    'published_at' => $preservePublication ? $previous : $data->publishedAt,
                ]);

                if ($page->saveEditorialContent() && $actor !== null) {
                    $this->audit->recordDatedPublication($actor, $page, $previous);
                }

                return $page;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['slug' => 'The slug has already been taken.']);
        }
    }
}
