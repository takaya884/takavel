<?php

declare(strict_types=1);

namespace IdentityAccess\Domain\Exception;

class UserNotFoundException extends \DomainException
{
    public function __construct(int|string $id)
    {
        parent::__construct("User not found: {$id}");
    }
}
