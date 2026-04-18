<?php

declare(strict_types=1);

namespace Content\Application\UseCase\Articles;

use Content\Application\DTO\ArticleDto;
use Content\Application\DTO\PaginatedResult;
use Content\Domain\Repository\ArticleRepository;
use Content\Domain\ValueObject\ArticleStatus;
use IdentityAccess\Domain\ValueObject\UserId;

final readonly class ListArticlesHandler
{
    public function __construct(private ArticleRepository $articles) {}

    /** @return PaginatedResult<ArticleDto> */
    public function handle(ListArticlesQuery $q): PaginatedResult
    {
        $page = max(1, $q->page);
        $per  = min(100, max(1, $q->perPage));

        $statuses = array_values(array_filter(
            array_map(static fn ($s) => ArticleStatus::tryFrom($s), $q->statuses),
        ));

        $res = $this->articles->paginate(
            page: $page,
            perPage: $per,
            q: $q->q,
            statuses: $statuses,
            authorId: $q->authorId !== null ? new UserId($q->authorId) : null,
            categoryId: $q->categoryId,
            sort: $q->sort,
        );

        return new PaginatedResult(
            items: array_map(static fn ($a) => ArticleDto::fromDomain($a), $res['items']),
            page: $page,
            perPage: $per,
            total: $res['total'],
        );
    }
}
