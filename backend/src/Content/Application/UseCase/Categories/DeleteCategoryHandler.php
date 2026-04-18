<?php

declare(strict_types=1);

namespace Content\Application\UseCase\Categories;

use Content\Domain\Exception\CategoryNotFoundException;
use Content\Domain\Repository\CategoryRepository;
use Content\Domain\ValueObject\CategoryId;
use Illuminate\Support\Facades\DB;

final readonly class DeleteCategoryHandler
{
    public function __construct(private CategoryRepository $categories) {}

    public function handle(DeleteCategoryCommand $cmd): void
    {
        DB::transaction(function () use ($cmd) {
            $c = $this->categories->findById(new CategoryId($cmd->id));
            if ($c === null) {
                throw new CategoryNotFoundException($cmd->id);
            }
            $this->categories->delete($c);
        });
    }
}
