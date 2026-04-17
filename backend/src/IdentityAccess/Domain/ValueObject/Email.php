<?php

declare(strict_types=1);

namespace IdentityAccess\Domain\ValueObject;

final readonly class Email
{
    public function __construct(public string $value)
    {
        if ($value === '' || mb_strlen($value) > 255) {
            throw new \InvalidArgumentException('Invalid email');
        }
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
