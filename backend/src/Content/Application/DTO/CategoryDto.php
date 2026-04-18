<?php

declare(strict_types=1);

namespace Content\Application\DTO;

use Content\Domain\Model\Category;

final readonly class CategoryDto
{
    public function __construct(
        public int $id,
        public string $name,
        public string $slug,
        public ?string $description,
        public ?int $articlesCount,
        public ?string $createdAt,
        public ?string $updatedAt,
    ) {}

    public static function fromDomain(Category $c, ?int $articlesCount = null): self
    {
        return new self(
            id: $c->id()?->value ?? 0,
            name: $c->name(),
            slug: $c->slug()->value,
            description: $c->description(),
            articlesCount: $articlesCount,
            createdAt: $c->createdAt()?->format(\DateTimeInterface::ATOM),
            updatedAt: $c->updatedAt()?->format(\DateTimeInterface::ATOM),
        );
    }
}
