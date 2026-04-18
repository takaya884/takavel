<?php

declare(strict_types=1);

namespace IdentityAccess\Domain\Model;

use IdentityAccess\Domain\ValueObject\Email;
use IdentityAccess\Domain\ValueObject\HashedPassword;
use IdentityAccess\Domain\ValueObject\Role;
use IdentityAccess\Domain\ValueObject\UserId;

final class User
{
    private function __construct(
        private ?UserId $id,
        private string $name,
        private Email $email,
        private HashedPassword $password,
        private Role $role,
        private ?\DateTimeImmutable $emailVerifiedAt,
        private ?\DateTimeImmutable $createdAt,
        private ?\DateTimeImmutable $updatedAt,
    ) {
        $this->assertName($name);
    }

    public static function create(
        string $name,
        Email $email,
        HashedPassword $password,
        Role $role,
    ): self {
        return new self(null, $name, $email, $password, $role, null, null, null);
    }

    public static function reconstitute(
        UserId $id,
        string $name,
        Email $email,
        HashedPassword $password,
        Role $role,
        ?\DateTimeImmutable $emailVerifiedAt,
        ?\DateTimeImmutable $createdAt,
        ?\DateTimeImmutable $updatedAt,
    ): self {
        return new self($id, $name, $email, $password, $role, $emailVerifiedAt, $createdAt, $updatedAt);
    }

    public function rename(string $name): void
    {
        $this->assertName($name);
        $this->name = $name;
    }

    public function changeEmail(Email $email): void
    {
        $this->email = $email;
    }

    public function changePassword(HashedPassword $password): void
    {
        $this->password = $password;
    }

    public function changeRole(Role $role): void
    {
        $this->role = $role;
    }

    public function id(): ?UserId { return $this->id; }
    public function name(): string { return $this->name; }
    public function email(): Email { return $this->email; }
    public function password(): HashedPassword { return $this->password; }
    public function role(): Role { return $this->role; }
    public function emailVerifiedAt(): ?\DateTimeImmutable { return $this->emailVerifiedAt; }
    public function createdAt(): ?\DateTimeImmutable { return $this->createdAt; }
    public function updatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    private function assertName(string $name): void
    {
        $len = mb_strlen($name);
        if ($len < 1 || $len > 100) {
            throw new \InvalidArgumentException('Name must be 1-100 chars');
        }
    }
}
