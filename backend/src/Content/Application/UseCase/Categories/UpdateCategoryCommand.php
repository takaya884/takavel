<?php

declare(strict_types=1);

namespace Content\Application\UseCase\Categories;

final readonly class UpdateCategoryCommand
{
    public function __construct(
        public int $id,
        public ?string $name = null,
        public ?string $slug = null,
        public ?string $description = null,
    ) {}
}
