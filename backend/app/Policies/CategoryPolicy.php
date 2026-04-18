<?php

declare(strict_types=1);

namespace App\Policies;

use Content\Infrastructure\Persistence\Eloquent\CategoryEloquent;
use IdentityAccess\Infrastructure\Persistence\Eloquent\UserEloquent;

class CategoryPolicy
{
    public function viewAny(UserEloquent $auth): bool { return true; }
    public function view(UserEloquent $auth, CategoryEloquent $target): bool { return true; }

    public function create(UserEloquent $auth): bool { return $auth->role === 'admin'; }
    public function update(UserEloquent $auth, CategoryEloquent $target): bool { return $auth->role === 'admin'; }
    public function delete(UserEloquent $auth, CategoryEloquent $target): bool { return $auth->role === 'admin'; }
}
