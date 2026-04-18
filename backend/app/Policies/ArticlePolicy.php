<?php

declare(strict_types=1);

namespace App\Policies;

use Content\Infrastructure\Persistence\Eloquent\ArticleEloquent;
use IdentityAccess\Infrastructure\Persistence\Eloquent\UserEloquent;

class ArticlePolicy
{
    public function viewAny(UserEloquent $auth): bool { return true; }

    public function view(UserEloquent $auth, ArticleEloquent $target): bool
    {
        if ($target->status === 'published') return true;
        if ($auth->role === 'admin') return true;
        return (int) $target->author_id === (int) $auth->id;
    }

    public function create(UserEloquent $auth): bool
    {
        return in_array($auth->role, ['admin', 'editor'], true);
    }

    public function update(UserEloquent $auth, ArticleEloquent $target): bool
    {
        if ($auth->role === 'admin') return true;
        if ($auth->role === 'editor') {
            return (int) $target->author_id === (int) $auth->id;
        }
        return false;
    }

    public function delete(UserEloquent $auth, ArticleEloquent $target): bool
    {
        return $this->update($auth, $target);
    }
}
