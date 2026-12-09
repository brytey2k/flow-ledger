<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Spatie\LaravelData\Data;

/**
 * Where a paged list is: the page shown, how many there are, and which rows it holds. The page sends the rows
 * themselves in a prop of their own, and the Pagination component builds each page's link from the current URL, so
 * the list's filters stay in it.
 */
final class PaginationData extends Data
{
    public function __construct(
        public int $currentPage,
        public int $lastPage,
        public int $perPage,
        public int $total,
        /** The position of the first row shown, counting from 1; null when the page is empty. */
        public int|null $from,
        public int|null $to,
    ) {}

    /**
     * @template TValue
     *
     * @param LengthAwarePaginator<int, TValue> $paginator
     */
    public static function fromPaginator(LengthAwarePaginator $paginator): self
    {
        return new self(
            currentPage: $paginator->currentPage(),
            lastPage: $paginator->lastPage(),
            perPage: $paginator->perPage(),
            total: $paginator->total(),
            from: $paginator->firstItem(),
            to: $paginator->lastItem(),
        );
    }
}
