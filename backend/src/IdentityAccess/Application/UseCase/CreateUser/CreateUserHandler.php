<?php

declare(strict_types=1);

namespace IdentityAccess\Application\UseCase\CreateUser;

use Audit\Application\Service\ActivityLogger;
use Audit\Domain\ValueObject\SubjectRef;
use IdentityAccess\Application\DTO\UserDto;
use IdentityAccess\Domain\Exception\UserAlreadyExistsException;
use IdentityAccess\Domain\Model\User;
use IdentityAccess\Domain\Repository\UserRepository;
use IdentityAccess\Domain\ValueObject\Email;
use IdentityAccess\Domain\ValueObject\HashedPassword;
use IdentityAccess\Domain\ValueObject\Role;
use Illuminate\Support\Facades\DB;

final readonly class CreateUserHandler
{
    public function __construct(
        private UserRepository $users,
        private ActivityLogger $logger,
    ) {}

    public function handle(CreateUserCommand $cmd): UserDto
    {
        $dto = DB::transaction(function () use ($cmd) {
            $email = new Email($cmd->email);
            if ($this->users->existsByEmail($email)) {
                throw new UserAlreadyExistsException($cmd->email);
            }

            $user = User::create(
                name: $cmd->name,
                email: $email,
                password: HashedPassword::fromPlain($cmd->password),
                role: Role::from($cmd->role),
            );

            return UserDto::fromDomain($this->users->save($user));
        });

        $this->logger->log('users.created', new SubjectRef('User', $dto->id), [
            'name'  => $dto->name,
            'email' => $dto->email,
            'role'  => $dto->role,
        ]);

        return $dto;
    }
}
