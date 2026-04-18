<?php

declare(strict_types=1);

namespace Content\Application\UseCase\Categories;

use Audit\Application\Service\ActivityLogger;
use Audit\Domain\ValueObject\SubjectRef;
use Content\Domain\Exception\CategoryNotFoundException;
use Content\Domain\Repository\CategoryRepository;
use Content\Domain\ValueObject\CategoryId;
use Illuminate\Support\Facades\DB;

final readonly class DeleteCategoryHandler
{
    public function __construct(
        private CategoryRepository $categories,
        private ActivityLogger $logger,
    ) {}

    public function handle(DeleteCategoryCommand $cmd): void
    {
        $snapshot = DB::transaction(function () use ($cmd) {
            $c = $this->categories->findById(new CategoryId($cmd->id));
            if ($c === null) {
                throw new CategoryNotFoundException($cmd->id);
            }
            $snap = ['id' => $c->id()?->value, 'name' => $c->name(), 'slug' => $c->slug()->value];
            $this->categories->delete($c);
            return $snap;
        });

        $this->logger->log('categories.deleted', new SubjectRef('Category', (int) $snapshot['id']), $snapshot);
    }
}
