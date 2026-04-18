<?php

declare(strict_types=1);

namespace Content\Domain\Exception;

class CategoryNotFoundException extends \DomainException
{
    public function __construct(int|string $id)
    {
        parent::__construct("Category not found: {$id}");
    }
}
