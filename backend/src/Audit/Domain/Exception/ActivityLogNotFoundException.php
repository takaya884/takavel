<?php

declare(strict_types=1);

namespace Audit\Domain\Exception;

class ActivityLogNotFoundException extends \DomainException
{
    public function __construct(int|string $id)
    {
        parent::__construct("ActivityLog not found: {$id}");
    }
}
