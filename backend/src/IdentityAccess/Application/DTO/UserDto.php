<?php

declare(strict_types=1);

namespace IdentityAccess\Application\DTO;

use IdentityAccess\Domain\Model\User;

final readonly class UserDto
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public string $role,
        public ?string $emailVerifiedAt,
        public ?string $createdAt,
        public ?string $updatedAt,
    ) {}

    public static function fromDomain(User $user): self
    {
        return new self(
            id: $user->id()?->value ?? 0,
            name: $user->name(),
            email: (string) $user->email(),
            role: $user->role()->value,
            emailVerifiedAt: $user->emailVerifiedAt()?->format(\DateTimeInterface::ATOM),
            createdAt: $user->createdAt()?->format(\DateTimeInterface::ATOM),
            updatedAt: $user->updatedAt()?->format(\DateTimeInterface::ATOM),
        );
    }
}
