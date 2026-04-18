<?php

declare(strict_types=1);

namespace Audit\Domain\ValueObject;

final readonly class Action
{
    public function __construct(public string $value)
    {
        if (! preg_match('/^[a-z_]+\.[a-z_\.]+$/', $value) || mb_strlen($value) > 64) {
            throw new \InvalidArgumentException('Action must match "resource.verb" and be <= 64 chars');
        }
    }

    public function __toString(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
