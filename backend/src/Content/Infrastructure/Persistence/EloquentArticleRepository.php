<?php

declare(strict_types=1);

namespace Content\Infrastructure\Persistence;

use Content\Domain\Model\Article;
use Content\Domain\Repository\ArticleRepository;
use Content\Domain\ValueObject\ArticleId;
use Content\Domain\ValueObject\ArticleStatus;
use Content\Domain\ValueObject\Slug;
use Content\Infrastructure\Persistence\Eloquent\ArticleEloquent;
use Content\Infrastructure\Persistence\Mapper\ArticleMapper;
use IdentityAccess\Domain\ValueObject\UserId;

final class EloquentArticleRepository implements ArticleRepository
{
    public function findById(ArticleId $id): ?Article
    {
        $row = ArticleEloquent::find($id->value);
        return $row ? ArticleMapper::toDomain($row) : null;
    }

    public function existsBySlug(Slug $slug, ?ArticleId $excludeId = null): bool
    {
        $q = ArticleEloquent::where('slug', $slug->value);
        if ($excludeId !== null) {
            $q->where('id', '!=', $excludeId->value);
        }
        return $q->exists();
    }

    public function save(Article $article): Article
    {
        $row = $article->id() !== null
            ? ArticleEloquent::findOrFail($article->id()->value)
            : new ArticleEloquent();
        ArticleMapper::applyToEloquent($article, $row);
        $row->save();
        return ArticleMapper::toDomain($row->refresh());
    }

    public function delete(Article $article): void
    {
        if ($article->id() === null) {
            return;
        }
        ArticleEloquent::where('id', $article->id()->value)->delete();
    }

    public function paginate(
        int $page,
        int $perPage,
        ?string $q = null,
        array $statuses = [],
        ?UserId $authorId = null,
        ?int $categoryId = null,
        string $sort = '-created_at',
    ): array {
        $query = ArticleEloquent::query();

        if ($q !== null && $q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('title', 'like', "%{$q}%")
                  ->orWhere('body', 'like', "%{$q}%");
            });
        }

        if (count($statuses) > 0) {
            $query->whereIn('status', array_map(fn ($s) => $s->value, $statuses));
        }

        if ($authorId !== null) {
            $query->where('author_id', $authorId->value);
        }

        if ($categoryId !== null) {
            $query->where('category_id', $categoryId);
        }

        [$col, $dir] = $this->parseSort($sort);
        $query->orderBy($col, $dir);

        $total = (int) $query->count();
        $rows = $query->offset(($page - 1) * $perPage)->limit($perPage)->get();

        return [
            'items' => $rows->map(fn ($r) => ArticleMapper::toDomain($r))->values()->all(),
            'total' => $total,
        ];
    }

    /** @return array{0: string, 1: string} */
    private function parseSort(string $sort): array
    {
        $allowed = ['title', 'status', 'published_at', 'created_at', 'updated_at'];
        $direction = 'asc';
        $column = $sort;
        if (str_starts_with($sort, '-')) {
            $direction = 'desc';
            $column = substr($sort, 1);
        }
        if (! in_array($column, $allowed, true)) {
            $column = 'created_at';
            $direction = 'desc';
        }
        return [$column, $direction];
    }
}
