<?php

declare(strict_types=1);

namespace Content\Domain\Repository;

use Content\Domain\Model\Article;
use Content\Domain\ValueObject\ArticleId;
use Content\Domain\ValueObject\ArticleStatus;
use Content\Domain\ValueObject\Slug;
use IdentityAccess\Domain\ValueObject\UserId;

interface ArticleRepository
{
    public function findById(ArticleId $id): ?Article;

    public function existsBySlug(Slug $slug, ?ArticleId $excludeId = null): bool;

    public function save(Article $article): Article;

    public function delete(Article $article): void;

    /**
     * @param  list<ArticleStatus>  $statuses   空なら全件、指定ありなら絞り込み
     * @return array{items: list<Article>, total: int}
     */
    public function paginate(
        int $page,
        int $perPage,
        ?string $q = null,
        array $statuses = [],
        ?UserId $authorId = null,
        ?int $categoryId = null,
        string $sort = '-created_at',
    ): array;
}
