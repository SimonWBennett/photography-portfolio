<?php

namespace App\Actions\Pages;

use App\Data\PageData;
use App\Models\Page;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class SavePageAction
{
    public function handle(Page $page, PageData $data): Page
    {
        $page->fill([
            'title' => $data->title,
            'slug' => $data->slug,
            'body' => $data->body,
            'published_at' => $data->publishedAt,
        ]);

        try {
            $page->saveEditorialContent();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['slug' => 'The slug has already been taken.']);
        }

        return $page;
    }
}
