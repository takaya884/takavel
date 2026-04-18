<?php

declare(strict_types=1);

namespace Content\Application\UseCase\Articles;

use Content\Application\DTO\ArticleDto;
use Content\Domain\Exception\ArticleNotFoundException;
use Content\Domain\Repository\ArticleRepository;
use Content\Domain\ValueObject\ArticleId;

final readonly class GetArticleHandler
{
    public function __construct(private ArticleRepository $articles) {}

    public function handle(GetArticleQuery $q): ArticleDto
    {
        $a = $this->articles->findById(new ArticleId($q->id));
        if ($a === null) {
            throw new ArticleNotFoundException($q->id);
        }
        return ArticleDto::fromDomain($a);
    }
}
