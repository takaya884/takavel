<?php

declare(strict_types=1);

namespace Content\Domain\Exception;

class ArticleNotFoundException extends \DomainException
{
    public function __construct(int|string $id)
    {
        parent::__construct("Article not found: {$id}");
    }
}
