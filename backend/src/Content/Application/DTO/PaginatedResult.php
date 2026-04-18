<?php

declare(strict_types=1);

namespace Content\Application\DTO;

/**
 * @template T
 */
final readonly class PaginatedResult
{
    /** @param list<T> $items */
    public function __construct(
        public array $items,
        public int $page,
        public int $perPage,
        public int $total,
    ) {}

    public function totalPages(): int
    {
        return (int) max(1, ceil($this->total / max(1, $this->perPage)));
    }
}
