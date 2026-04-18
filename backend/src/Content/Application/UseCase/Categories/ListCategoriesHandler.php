<?php

declare(strict_types=1);

namespace Content\Application\UseCase\Categories;

use Content\Application\DTO\CategoryDto;
use Content\Application\DTO\PaginatedResult;
use Content\Domain\Repository\CategoryRepository;

final readonly class ListCategoriesHandler
{
    public function __construct(private CategoryRepository $categories) {}

    /** @return PaginatedResult<CategoryDto> */
    public function handle(ListCategoriesQuery $q): PaginatedResult
    {
        $page = max(1, $q->page);
        $per  = min(100, max(1, $q->perPage));

        $res = $this->categories->paginate($page, $per, $q->q, $q->sort);

        $items = array_map(
            static fn ($row) => CategoryDto::fromDomain($row['category'], $row['articles_count']),
            $res['items'],
        );

        return new PaginatedResult($items, $page, $per, $res['total']);
    }
}
