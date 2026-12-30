<?php

namespace App\Actions\Pages;

use App\Actions\DeleteEditorialResourceAction;
use App\Models\Page;
use App\Models\User;

class DeletePageAction
{
    public function __construct(private DeleteEditorialResourceAction $delete) {}

    public function handle(Page $page, User $actor): void
    {
        $this->delete->handle($actor, $page);
    }
}
