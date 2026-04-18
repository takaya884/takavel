<?php

declare(strict_types=1);

namespace Content\Infrastructure\Persistence\Mapper;

use Content\Domain\Model\Category;
use Content\Domain\ValueObject\CategoryId;
use Content\Domain\ValueObject\Slug;
use Content\Infrastructure\Persistence\Eloquent\CategoryEloquent;

final class CategoryMapper
{
    public static function toDomain(CategoryEloquent $row): Category
    {
        return Category::reconstitute(
            id: new CategoryId((int) $row->id),
            name: (string) $row->name,
            slug: new Slug((string) $row->slug),
            description: $row->description !== null ? (string) $row->description : null,
            createdAt: $row->created_at ? \DateTimeImmutable::createFromInterface($row->created_at) : null,
            updatedAt: $row->updated_at ? \DateTimeImmutable::createFromInterface($row->updated_at) : null,
        );
    }

    public static function applyToEloquent(Category $c, CategoryEloquent $row): void
    {
        $row->name = $c->name();
        $row->slug = $c->slug()->value;
        $row->description = $c->description();
    }
}
