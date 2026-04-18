<?php

declare(strict_types=1);

namespace IdentityAccess\Domain\ValueObject;

final readonly class HashedPassword
{
    private function __construct(public string $value) {}

    public static function fromPlain(string $plain): self
    {
        if (mb_strlen($plain) < 4) {
            throw new \InvalidArgumentException('Password too short (min 4)');
        }
        return new self(password_hash($plain, PASSWORD_BCRYPT));
    }

    public static function fromHash(string $hash): self
    {
        return new self($hash);
    }

    public function matches(string $plain): bool
    {
        return password_verify($plain, $this->value);
    }
}
