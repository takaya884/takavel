<?php

declare(strict_types=1);

namespace IdentityAccess\Domain\ValueObject;

final readonly class UserId
{
    public function __construct(public int $value)
    {
        if ($value < 1) {
            throw new \InvalidArgumentException('UserId must be positive');
        }
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
