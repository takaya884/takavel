<?php

declare(strict_types=1);

namespace Content\Application\UseCase\Articles;

final readonly class ListArticlesQuery
{
    /** @param list<string> $statuses */
    public function __construct(
        public int $page = 1,
        public int $perPage = 20,
        public ?string $q = null,
        public array $statuses = [],
        public ?int $authorId = null,
        public ?int $categoryId = null,
        public string $sort = '-created_at',
    ) {}
}
