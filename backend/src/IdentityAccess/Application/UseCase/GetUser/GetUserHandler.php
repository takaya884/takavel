<?php

declare(strict_types=1);

namespace IdentityAccess\Application\UseCase\GetUser;

use IdentityAccess\Application\DTO\UserDto;
use IdentityAccess\Domain\Exception\UserNotFoundException;
use IdentityAccess\Domain\Repository\UserRepository;
use IdentityAccess\Domain\ValueObject\UserId;

final readonly class GetUserHandler
{
    public function __construct(private UserRepository $users) {}

    public function handle(GetUserQuery $query): UserDto
    {
        $user = $this->users->findById(new UserId($query->id));
        if ($user === null) {
            throw new UserNotFoundException($query->id);
        }
        return UserDto::fromDomain($user);
    }
}
