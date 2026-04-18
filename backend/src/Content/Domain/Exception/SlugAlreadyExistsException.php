<?php

declare(strict_types=1);

namespace Content\Domain\Exception;

class SlugAlreadyExistsException extends \DomainException
{
    public function __construct(string $slug)
    {
        parent::__construct("Slug already exists: {$slug}");
    }
}
