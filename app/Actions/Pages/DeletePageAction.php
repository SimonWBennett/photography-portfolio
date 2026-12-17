<?php

namespace App\Actions\Pages;

use App\Models\Page;

class DeletePageAction
{
    public function handle(Page $page): void
    {
        $page->delete();
    }
}
