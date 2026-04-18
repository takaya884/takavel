<?php

declare(strict_types=1);

namespace Content\Application\UseCase\Articles;

final readonly class GetArticleQuery
{
    public function __construct(public int $id) {}
}
