<?php

declare(strict_types=1);

namespace App\Policies;

use Audit\Infrastructure\Persistence\Eloquent\ActivityLogEloquent;
use IdentityAccess\Infrastructure\Persistence\Eloquent\UserEloquent;

class ActivityLogPolicy
{
    public function viewAny(UserEloquent $auth): bool
    {
        return in_array($auth->role, ['admin', 'editor'], true);
    }

    public function view(UserEloquent $auth, ActivityLogEloquent $target): bool
    {
        if ($auth->role === 'admin') return true;
        if ($auth->role === 'editor') {
            return (int) ($target->user_id ?? 0) === (int) $auth->id;
        }
        return false;
    }
}
