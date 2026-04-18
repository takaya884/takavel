<?php

declare(strict_types=1);

namespace Content\Application\UseCase\Categories;

final readonly class DeleteCategoryCommand
{
    public function __construct(public int $id) {}
}
