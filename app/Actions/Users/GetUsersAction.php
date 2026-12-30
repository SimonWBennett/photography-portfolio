<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Support\CollectionLimits;
use App\Support\CollectionPagination;
use Illuminate\Pagination\LengthAwarePaginator;

class GetUsersAction
{
    /** @return LengthAwarePaginator<int, User> */
    public function handle(): LengthAwarePaginator
    {
        $query = User::query()->orderBy('name')->orderBy('id')->select(['id', 'name', 'email', 'email_verified_at', 'created_at', 'updated_at', 'permissions', 'suspended']);

        return CollectionPagination::paginate($query, CollectionLimits::get('admin_page_size', 25));
    }
}
