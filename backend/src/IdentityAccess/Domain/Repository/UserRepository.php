<?php

declare(strict_types=1);

namespace IdentityAccess\Domain\Repository;

use IdentityAccess\Domain\Model\User;
use IdentityAccess\Domain\ValueObject\Email;
use IdentityAccess\Domain\ValueObject\Role;
use IdentityAccess\Domain\ValueObject\UserId;

interface UserRepository
{
    public function findById(UserId $id): ?User;

    public function findByEmail(Email $email): ?User;

    public function existsByEmail(Email $email): bool;

    public function save(User $user): User;

    public function delete(User $user): void;

    public function countByRole(Role $role): int;

    /**
     * @param  non-empty-string|null  $q      name/email の部分一致
     * @param  non-empty-string       $sort   例: "-created_at"
     * @return array{items: list<User>, total: int}
     */
    public function paginate(
        int $page,
        int $perPage,
        ?string $q = null,
        ?Role $role = null,
        string $sort = '-created_at',
    ): array;
}
