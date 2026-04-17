<?php

declare(strict_types=1);

namespace IdentityAccess\Domain\ValueObject;

enum Role: string
{
    case Admin  = 'admin';
    case Editor = 'editor';
    case Viewer = 'viewer';

    public function canManageUsers(): bool
    {
        return $this === self::Admin;
    }

    public function canManageCategories(): bool
    {
        return $this === self::Admin;
    }

    public function canCreateArticle(): bool
    {
        return in_array($this, [self::Admin, self::Editor], true);
    }
}
