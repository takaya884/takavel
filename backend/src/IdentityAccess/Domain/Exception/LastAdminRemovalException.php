<?php

declare(strict_types=1);

namespace IdentityAccess\Domain\Exception;

class LastAdminRemovalException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('最後の admin は削除・ロール変更できません');
    }
}
