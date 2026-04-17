<?php

declare(strict_types=1);

namespace IdentityAccess\Domain\Repository;

use IdentityAccess\Domain\ValueObject\Email;
use IdentityAccess\Domain\ValueObject\UserId;

interface UserRepository
{
    public function findById(UserId $id): ?object;

    public function findByEmail(Email $email): ?object;
}
