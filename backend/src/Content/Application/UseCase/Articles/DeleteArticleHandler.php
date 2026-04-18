<?php

declare(strict_types=1);

namespace Content\Application\UseCase\Articles;

use Audit\Application\Service\ActivityLogger;
use Audit\Domain\ValueObject\SubjectRef;
use Content\Domain\Exception\ArticleNotFoundException;
use Content\Domain\Repository\ArticleRepository;
use Content\Domain\ValueObject\ArticleId;
use Illuminate\Support\Facades\DB;

final readonly class DeleteArticleHandler
{
    public function __construct(
        private ArticleRepository $articles,
        private ActivityLogger $logger,
    ) {}

    public function handle(DeleteArticleCommand $cmd): void
    {
        $snapshot = DB::transaction(function () use ($cmd) {
            $a = $this->articles->findById(new ArticleId($cmd->id));
            if ($a === null) {
                throw new ArticleNotFoundException($cmd->id);
            }
            $snap = ['id' => $a->id()?->value, 'title' => $a->title()];
            $this->articles->delete($a);
            return $snap;
        });

        $this->logger->log('articles.deleted', new SubjectRef('Article', (int) $snapshot['id']), $snapshot);
    }
}
