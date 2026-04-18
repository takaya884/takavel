<?php

declare(strict_types=1);

namespace App\Policies;

use IdentityAccess\Infrastructure\Persistence\Eloquent\UserEloquent;

class UserPolicy
{
    public function viewAny(UserEloquent $auth): bool
    {
        return $auth->role === 'admin';
    }

    public function view(UserEloquent $auth, UserEloquent $target): bool
    {
        return $auth->role === 'admin';
    }

    public function create(UserEloquent $auth): bool
    {
        return $auth->role === 'admin';
    }

    public function update(UserEloquent $auth, UserEloquent $target): bool
    {
        return $auth->role === 'admin';
    }

    public function delete(UserEloquent $auth, UserEloquent $target): bool
    {
        if ($auth->role !== 'admin') {
            return false;
        }
        // 自分自身の削除は禁止
        return (int) $auth->id !== (int) $target->id;
    }
}
