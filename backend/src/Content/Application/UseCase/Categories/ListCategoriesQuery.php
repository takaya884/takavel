<?php

declare(strict_types=1);

namespace Content\Application\UseCase\Categories;

final readonly class ListCategoriesQuery
{
    public function __construct(
        public int $page = 1,
        public int $perPage = 20,
        public ?string $q = null,
        public string $sort = 'name',
    ) {}
}
