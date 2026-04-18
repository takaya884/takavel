<?php

declare(strict_types=1);

namespace Content\Infrastructure\Persistence\Mapper;

use Content\Domain\Model\Article;
use Content\Domain\ValueObject\ArticleId;
use Content\Domain\ValueObject\ArticleStatus;
use Content\Domain\ValueObject\CategoryId;
use Content\Domain\ValueObject\Slug;
use Content\Infrastructure\Persistence\Eloquent\ArticleEloquent;
use IdentityAccess\Domain\ValueObject\UserId;

final class ArticleMapper
{
    public static function toDomain(ArticleEloquent $row): Article
    {
        return Article::reconstitute(
            id: new ArticleId((int) $row->id),
            authorId: new UserId((int) $row->author_id),
            categoryId: $row->category_id !== null ? new CategoryId((int) $row->category_id) : null,
            title: (string) $row->title,
            slug: new Slug((string) $row->slug),
            body: (string) $row->body,
            status: ArticleStatus::from((string) $row->status),
            publishedAt: $row->published_at ? \DateTimeImmutable::createFromInterface($row->published_at) : null,
            createdAt: $row->created_at ? \DateTimeImmutable::createFromInterface($row->created_at) : null,
            updatedAt: $row->updated_at ? \DateTimeImmutable::createFromInterface($row->updated_at) : null,
        );
    }

    public static function applyToEloquent(Article $a, ArticleEloquent $row): void
    {
        $row->author_id = $a->authorId()->value;
        $row->category_id = $a->categoryId()?->value;
        $row->title = $a->title();
        $row->slug = $a->slug()->value;
        $row->body = $a->body();
        $row->status = $a->status()->value;
        $row->published_at = $a->publishedAt();
    }
}
