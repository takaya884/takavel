<?php

declare(strict_types=1);

namespace Content\Application\UseCase\Articles;

use Content\Domain\Exception\ArticleNotFoundException;
use Content\Domain\Repository\ArticleRepository;
use Content\Domain\ValueObject\ArticleId;
use Illuminate\Support\Facades\DB;

final readonly class DeleteArticleHandler
{
    public function __construct(private ArticleRepository $articles) {}

    public function handle(DeleteArticleCommand $cmd): void
    {
        DB::transaction(function () use ($cmd) {
            $a = $this->articles->findById(new ArticleId($cmd->id));
            if ($a === null) {
                throw new ArticleNotFoundException($cmd->id);
            }
            $this->articles->delete($a);
        });
    }
}
