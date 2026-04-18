<?php

declare(strict_types=1);

namespace Content\Application\UseCase\Categories;

final readonly class CreateCategoryCommand
{
    public function __construct(
        public string $name,
        public ?string $slug = null,
        public ?string $description = null,
    ) {}
}
