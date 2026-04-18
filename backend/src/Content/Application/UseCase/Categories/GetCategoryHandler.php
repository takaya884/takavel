<?php

declare(strict_types=1);

namespace Content\Application\UseCase\Categories;

use Content\Application\DTO\CategoryDto;
use Content\Domain\Exception\CategoryNotFoundException;
use Content\Domain\Repository\CategoryRepository;
use Content\Domain\ValueObject\CategoryId;

final readonly class GetCategoryHandler
{
    public function __construct(private CategoryRepository $categories) {}

    public function handle(GetCategoryQuery $q): CategoryDto
    {
        $c = $this->categories->findById(new CategoryId($q->id));
        if ($c === null) {
            throw new CategoryNotFoundException($q->id);
        }
        return CategoryDto::fromDomain($c);
    }
}
