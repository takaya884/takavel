<?php

declare(strict_types=1);

namespace IdentityAccess\Infrastructure\Persistence;

use IdentityAccess\Domain\Model\User;
use IdentityAccess\Domain\Repository\UserRepository;
use IdentityAccess\Domain\ValueObject\Email;
use IdentityAccess\Domain\ValueObject\Role;
use IdentityAccess\Domain\ValueObject\UserId;
use IdentityAccess\Infrastructure\Persistence\Eloquent\UserEloquent;
use IdentityAccess\Infrastructure\Persistence\Mapper\UserMapper;

final class EloquentUserRepository implements UserRepository
{
    public function findById(UserId $id): ?User
    {
        $row = UserEloquent::find($id->value);
        return $row ? UserMapper::toDomain($row) : null;
    }

    public function findByEmail(Email $email): ?User
    {
        $row = UserEloquent::where('email', $email->value)->first();
        return $row ? UserMapper::toDomain($row) : null;
    }

    public function existsByEmail(Email $email): bool
    {
        return UserEloquent::where('email', $email->value)->exists();
    }

    public function save(User $user): User
    {
        $row = $user->id() !== null
            ? UserEloquent::findOrFail($user->id()->value)
            : new UserEloquent();

        UserMapper::applyToEloquent($user, $row);
        $row->save();

        return UserMapper::toDomain($row->refresh());
    }

    public function delete(User $user): void
    {
        if ($user->id() === null) {
            return;
        }
        UserEloquent::where('id', $user->id()->value)->delete();
    }

    public function countByRole(Role $role): int
    {
        return UserEloquent::where('role', $role->value)->count();
    }

    public function paginate(
        int $page,
        int $perPage,
        ?string $q = null,
        ?Role $role = null,
        string $sort = '-created_at',
    ): array {
        $query = UserEloquent::query();

        if ($q !== null && $q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                  ->orWhere('email', 'like', "%{$q}%");
            });
        }

        if ($role !== null) {
            $query->where('role', $role->value);
        }

        [$sortColumn, $sortDirection] = $this->parseSort($sort);
        $query->orderBy($sortColumn, $sortDirection);

        $total = (int) $query->count();
        $rows = $query->offset(($page - 1) * $perPage)->limit($perPage)->get();

        return [
            'items' => $rows->map(fn ($r) => UserMapper::toDomain($r))->values()->all(),
            'total' => $total,
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function parseSort(string $sort): array
    {
        $allowed = ['id', 'name', 'email', 'role', 'created_at', 'updated_at'];
        $direction = 'asc';
        $column = $sort;

        if (str_starts_with($sort, '-')) {
            $direction = 'desc';
            $column = substr($sort, 1);
        }

        if (! in_array($column, $allowed, true)) {
            $column = 'created_at';
            $direction = 'desc';
        }

        return [$column, $direction];
    }
}
