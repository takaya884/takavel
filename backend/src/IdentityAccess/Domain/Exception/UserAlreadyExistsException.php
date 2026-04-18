<?php

declare(strict_types=1);

namespace IdentityAccess\Domain\Exception;

class UserAlreadyExistsException extends \DomainException
{
    public function __construct(string $email)
    {
        parent::__construct("User already exists: {$email}");
    }
}
