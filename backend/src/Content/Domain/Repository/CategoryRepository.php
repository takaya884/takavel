<?php

declare(strict_types=1);

namespace Content\Domain\Repository;

use Content\Domain\Model\Category;
use Content\Domain\ValueObject\CategoryId;
use Content\Domain\ValueObject\Slug;

interface CategoryRepository
{
    public function findById(CategoryId $id): ?Category;

    public function findBySlug(Slug $slug): ?Category;

    public function existsBySlug(Slug $slug): bool;

    public function save(Category $category): Category;

    public function delete(Category $category): void;

    /**
     * @return array{items: list<array{category: Category, articles_count: int}>, total: int}
     */
    public function paginate(int $page, int $perPage, ?string $q = null, string $sort = 'name'): array;
}
