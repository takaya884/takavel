<?php

declare(strict_types=1);

namespace IdentityAccess\Infrastructure\Persistence\Mapper;

use IdentityAccess\Domain\Model\User;
use IdentityAccess\Domain\ValueObject\Email;
use IdentityAccess\Domain\ValueObject\HashedPassword;
use IdentityAccess\Domain\ValueObject\Role;
use IdentityAccess\Domain\ValueObject\UserId;
use IdentityAccess\Infrastructure\Persistence\Eloquent\UserEloquent;

final class UserMapper
{
    public static function toDomain(UserEloquent $row): User
    {
        return User::reconstitute(
            id: new UserId((int) $row->id),
            name: (string) $row->name,
            email: new Email((string) $row->email),
            password: HashedPassword::fromHash((string) $row->password),
            role: Role::from((string) $row->role),
            emailVerifiedAt: $row->email_verified_at
                ? \DateTimeImmutable::createFromInterface($row->email_verified_at)
                : null,
            createdAt: $row->created_at
                ? \DateTimeImmutable::createFromInterface($row->created_at)
                : null,
            updatedAt: $row->updated_at
                ? \DateTimeImmutable::createFromInterface($row->updated_at)
                : null,
        );
    }

    public static function applyToEloquent(User $user, UserEloquent $row): void
    {
        $row->name = $user->name();
        $row->email = (string) $user->email();
        // Laravel の hashed キャストは isHashed() で判定して skip するので、
        // bcrypt 済みの値を代入しても二重ハッシュにならない
        $row->password = $user->password()->value;
        $row->role = $user->role()->value;
    }
}
