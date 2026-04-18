<?php

declare(strict_types=1);

namespace Content\Application\DTO;

use Content\Domain\Model\Article;

final readonly class ArticleDto
{
    public function __construct(
        public int $id,
        public int $authorId,
        public ?int $categoryId,
        public string $title,
        public string $slug,
        public string $body,
        public string $status,
        public ?string $publishedAt,
        public ?string $createdAt,
        public ?string $updatedAt,
    ) {}

    public static function fromDomain(Article $a): self
    {
        return new self(
            id: $a->id()?->value ?? 0,
            authorId: $a->authorId()->value,
            categoryId: $a->categoryId()?->value,
            title: $a->title(),
            slug: $a->slug()->value,
            body: $a->body(),
            status: $a->status()->value,
            publishedAt: $a->publishedAt()?->format(\DateTimeInterface::ATOM),
            createdAt: $a->createdAt()?->format(\DateTimeInterface::ATOM),
            updatedAt: $a->updatedAt()?->format(\DateTimeInterface::ATOM),
        );
    }
}
