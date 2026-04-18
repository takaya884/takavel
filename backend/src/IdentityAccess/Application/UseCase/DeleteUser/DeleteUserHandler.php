<?php

declare(strict_types=1);

namespace IdentityAccess\Application\UseCase\DeleteUser;

use IdentityAccess\Domain\Exception\LastAdminRemovalException;
use IdentityAccess\Domain\Exception\UserNotFoundException;
use IdentityAccess\Domain\Repository\UserRepository;
use IdentityAccess\Domain\ValueObject\Role;
use IdentityAccess\Domain\ValueObject\UserId;
use Illuminate\Support\Facades\DB;

final readonly class DeleteUserHandler
{
    public function __construct(private UserRepository $users) {}

    public function handle(DeleteUserCommand $cmd): void
    {
        DB::transaction(function () use ($cmd) {
            $user = $this->users->findById(new UserId($cmd->id));
            if ($user === null) {
                throw new UserNotFoundException($cmd->id);
            }

            if ($user->role() === Role::Admin && $this->users->countByRole(Role::Admin) <= 1) {
                throw new LastAdminRemovalException();
            }

            $this->users->delete($user);
        });
    }
}
