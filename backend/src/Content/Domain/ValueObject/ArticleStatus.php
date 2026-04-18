<?php

declare(strict_types=1);

namespace Content\Domain\ValueObject;

enum ArticleStatus: string
{
    case Draft     = 'draft';
    case Published = 'published';
    case Archived  = 'archived';
}
