<?php

declare(strict_types=1);

namespace Content\Application\UseCase\Articles;

use Audit\Application\Service\ActivityLogger;
use Audit\Domain\ValueObject\SubjectRef;
use Content\Application\DTO\ArticleDto;
use Content\Domain\Exception\ArticleNotFoundException;
use Content\Domain\Exception\SlugAlreadyExistsException;
use Content\Domain\Repository\ArticleRepository;
use Content\Domain\ValueObject\ArticleId;
use Content\Domain\ValueObject\ArticleStatus;
use Content\Domain\ValueObject\CategoryId;
use Content\Domain\ValueObject\Slug;
use Illuminate\Support\Facades\DB;

final readonly class UpdateArticleHandler
{
    public function __construct(
        private ArticleRepository $articles,
        private ActivityLogger $logger,
    ) {}

    public function handle(UpdateArticleCommand $cmd): ArticleDto
    {
        $dto = DB::transaction(function () use ($cmd) {
            $articleId = new ArticleId($cmd->id);
            $a = $this->articles->findById($articleId);
            if ($a === null) {
                throw new ArticleNotFoundException($cmd->id);
            }

            if ($cmd->title !== null) { $a->rename($cmd->title); }
            if ($cmd->body  !== null) { $a->changeBody($cmd->body); }

            if ($cmd->clearCategory) {
                $a->changeCategory(null);
            } elseif ($cmd->categoryId !== null) {
                $a->changeCategory(new CategoryId($cmd->categoryId));
            }

            if ($cmd->slug !== null) {
                $newSlug = new Slug($cmd->slug);
                if (! $a->slug()->equals($newSlug)) {
                    if ($this->articles->existsBySlug($newSlug, $articleId)) {
                        throw new SlugAlreadyExistsException($newSlug->value);
                    }
                    $a->changeSlug($newSlug);
                }
            }

            if ($cmd->status !== null) {
                $a->changeStatus(ArticleStatus::from($cmd->status));
            }

            return ArticleDto::fromDomain($this->articles->save($a));
        });

        $changed = array_filter([
            'title'       => $cmd->title,
            'body'        => $cmd->body !== null ? '[updated]' : null,
            'slug'        => $cmd->slug,
            'category_id' => $cmd->clearCategory ? null : $cmd->categoryId,
            'status'      => $cmd->status,
        ], fn ($v) => $v !== null);

        $this->logger->log('articles.updated', new SubjectRef('Article', $dto->id), $changed);

        return $dto;
    }
}
