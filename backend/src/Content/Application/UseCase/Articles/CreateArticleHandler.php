<?php

declare(strict_types=1);

namespace Content\Application\UseCase\Articles;

use Content\Application\DTO\ArticleDto;
use Content\Domain\Exception\SlugAlreadyExistsException;
use Content\Domain\Model\Article;
use Content\Domain\Repository\ArticleRepository;
use Content\Domain\ValueObject\ArticleStatus;
use Content\Domain\ValueObject\CategoryId;
use Content\Domain\ValueObject\Slug;
use IdentityAccess\Domain\ValueObject\UserId;
use Illuminate\Support\Facades\DB;

final readonly class CreateArticleHandler
{
    public function __construct(private ArticleRepository $articles) {}

    public function handle(CreateArticleCommand $cmd): ArticleDto
    {
        return DB::transaction(function () use ($cmd) {
            $slug = $cmd->slug !== null ? new Slug($cmd->slug) : Slug::fromTitle($cmd->title);
            if ($this->articles->existsBySlug($slug)) {
                throw new SlugAlreadyExistsException($slug->value);
            }

            $article = Article::draft(
                authorId: new UserId($cmd->authorId),
                categoryId: $cmd->categoryId !== null ? new CategoryId($cmd->categoryId) : null,
                title: $cmd->title,
                slug: $slug,
                body: $cmd->body,
            );

            $status = ArticleStatus::from($cmd->status);
            if ($status !== ArticleStatus::Draft) {
                $article->changeStatus($status);
            }

            return ArticleDto::fromDomain($this->articles->save($article));
        });
    }
}
