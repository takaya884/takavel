<?php

declare(strict_types=1);

namespace IdentityAccess\Application\UseCase\UpdateUser;

use Audit\Application\Service\ActivityLogger;
use Audit\Domain\ValueObject\SubjectRef;
use IdentityAccess\Application\DTO\UserDto;
use IdentityAccess\Domain\Exception\LastAdminRemovalException;
use IdentityAccess\Domain\Exception\UserAlreadyExistsException;
use IdentityAccess\Domain\Exception\UserNotFoundException;
use IdentityAccess\Domain\Repository\UserRepository;
use IdentityAccess\Domain\ValueObject\Email;
use IdentityAccess\Domain\ValueObject\HashedPassword;
use IdentityAccess\Domain\ValueObject\Role;
use IdentityAccess\Domain\ValueObject\UserId;
use Illuminate\Support\Facades\DB;

final readonly class UpdateUserHandler
{
    public function __construct(
        private UserRepository $users,
        private ActivityLogger $logger,
    ) {}

    public function handle(UpdateUserCommand $cmd): UserDto
    {
        $dto = DB::transaction(function () use ($cmd) {
            $user = $this->users->findById(new UserId($cmd->id));
            if ($user === null) {
                throw new UserNotFoundException($cmd->id);
            }

            if ($cmd->email !== null) {
                $newEmail = new Email($cmd->email);
                if (! $user->email()->equals($newEmail)) {
                    if ($this->users->existsByEmail($newEmail)) {
                        throw new UserAlreadyExistsException($cmd->email);
                    }
                    $user->changeEmail($newEmail);
                }
            }

            if ($cmd->name !== null) {
                $user->rename($cmd->name);
            }

            if ($cmd->password !== null) {
                $user->changePassword(HashedPassword::fromPlain($cmd->password));
            }

            if ($cmd->role !== null) {
                $newRole = Role::from($cmd->role);
                if ($user->role() === Role::Admin && $newRole !== Role::Admin) {
                    if ($this->users->countByRole(Role::Admin) <= 1) {
                        throw new LastAdminRemovalException();
                    }
                }
                $user->changeRole($newRole);
            }

            return UserDto::fromDomain($this->users->save($user));
        });

        $changed = array_filter([
            'name'     => $cmd->name,
            'email'    => $cmd->email,
            'password' => $cmd->password !== null ? '***' : null,
            'role'     => $cmd->role,
        ], fn ($v) => $v !== null);

        $this->logger->log('users.updated', new SubjectRef('User', $dto->id), $changed);

        return $dto;
    }
}
