<?php

declare(strict_types=1);

namespace Content\Domain\ValueObject;

final readonly class ArticleId
{
    public function __construct(public int $value)
    {
        if ($value < 1) {
            throw new \InvalidArgumentException('ArticleId must be positive');
        }
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
