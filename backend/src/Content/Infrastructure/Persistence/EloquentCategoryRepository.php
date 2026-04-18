<?php

declare(strict_types=1);

namespace Content\Infrastructure\Persistence;

use Content\Domain\Model\Category;
use Content\Domain\Repository\CategoryRepository;
use Content\Domain\ValueObject\CategoryId;
use Content\Domain\ValueObject\Slug;
use Content\Infrastructure\Persistence\Eloquent\CategoryEloquent;
use Content\Infrastructure\Persistence\Mapper\CategoryMapper;

final class EloquentCategoryRepository implements CategoryRepository
{
    public function findById(CategoryId $id): ?Category
    {
        $row = CategoryEloquent::find($id->value);
        return $row ? CategoryMapper::toDomain($row) : null;
    }

    public function findBySlug(Slug $slug): ?Category
    {
        $row = CategoryEloquent::where('slug', $slug->value)->first();
        return $row ? CategoryMapper::toDomain($row) : null;
    }

    public function existsBySlug(Slug $slug): bool
    {
        return CategoryEloquent::where('slug', $slug->value)->exists();
    }

    public function save(Category $category): Category
    {
        $row = $category->id() !== null
            ? CategoryEloquent::findOrFail($category->id()->value)
            : new CategoryEloquent();
        CategoryMapper::applyToEloquent($category, $row);
        $row->save();
        return CategoryMapper::toDomain($row->refresh());
    }

    public function delete(Category $category): void
    {
        if ($category->id() === null) {
            return;
        }
        CategoryEloquent::where('id', $category->id()->value)->delete();
    }

    public function paginate(int $page, int $perPage, ?string $q = null, string $sort = 'name'): array
    {
        $query = CategoryEloquent::query()->withCount('articles');
        if ($q !== null && $q !== '') {
            $query->where('name', 'like', "%{$q}%");
        }

        [$col, $dir] = $this->parseSort($sort);
        $query->orderBy($col, $dir);

        $total = (int) $query->count();
        $rows = $query->offset(($page - 1) * $perPage)->limit($perPage)->get();

        return [
            'items' => $rows->map(fn ($r) => [
                'category'       => CategoryMapper::toDomain($r),
                'articles_count' => (int) ($r->articles_count ?? 0),
            ])->values()->all(),
            'total' => $total,
        ];
    }

    /** @return array{0: string, 1: string} */
    private function parseSort(string $sort): array
    {
        $allowed = ['name', 'slug', 'created_at', 'updated_at'];
        $direction = 'asc';
        $column = $sort;
        if (str_starts_with($sort, '-')) {
            $direction = 'desc';
            $column = substr($sort, 1);
        }
        if (! in_array($column, $allowed, true)) {
            $column = 'name';
            $direction = 'asc';
        }
        return [$column, $direction];
    }
}
