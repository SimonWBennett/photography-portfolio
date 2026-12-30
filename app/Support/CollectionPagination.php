<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

final class CollectionPagination
{
    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return LengthAwarePaginator<int, TModel>
     */
    public static function paginate(Builder $query, int $size): LengthAwarePaginator
    {
        $total = $query->count();
        $last = max(1, (int) ceil($total / $size));
        $page = request()->query('page');
        $number = $page === 'last' ? $last : min($last, max(1, (int) filter_var($page, FILTER_VALIDATE_INT)));

        return $query->paginate($size, page: $number, total: $total)->withQueryString();
    }

    /**
     * @param  LengthAwarePaginator<int, *>  $page
     * @return array{current_page: int, last_page: int, per_page: int, from: int|null, to: int|null, total: int}
     */
    public static function metadata(LengthAwarePaginator $page): array
    {
        return [
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'per_page' => $page->perPage(),
            'from' => $page->firstItem(),
            'to' => $page->lastItem(),
            'total' => $page->total(),
        ];
    }
}
