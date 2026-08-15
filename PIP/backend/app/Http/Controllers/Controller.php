<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

abstract class Controller
{
    /**
     * Return the full result set, or a paginated result when the opt-in
     * `?paginate=1` flag is present (deliverable D §5.2). Default page size
     * is 50, capped at 200.
     *
     * @return Collection<int, mixed>|LengthAwarePaginator
     */
    protected function paginateOrAll(Builder $query, Request $request): Collection|LengthAwarePaginator
    {
        if (! $request->boolean('paginate')) {
            return $query->get();
        }

        $perPage = min(200, max(1, $request->integer('per_page', 50)));
        $page = max(1, $request->integer('page', 1));

        return $query->paginate($perPage, ['*'], 'page', $page);
    }
}
