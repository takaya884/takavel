<?php

declare(strict_types=1);

namespace Content\Application\UseCase\Categories;

use Audit\Application\Service\ActivityLogger;
use Audit\Domain\ValueObject\SubjectRef;
use Content\Application\DTO\CategoryDto;
use Content\Domain\Exception\CategoryNotFoundException;
use Content\Domain\Exception\SlugAlreadyExistsException;
use Content\Domain\Repository\CategoryRepository;
use Content\Domain\ValueObject\CategoryId;
use Content\Domain\ValueObject\Slug;
use Illuminate\Support\Facades\DB;

final readonly class UpdateCategoryHandler
{
    public function __construct(
        private CategoryRepository $categories,
        private ActivityLogger $logger,
    ) {}

    public function handle(UpdateCategoryCommand $cmd): CategoryDto
    {
        $dto = DB::transaction(function () use ($cmd) {
            $c = $this->categories->findById(new CategoryId($cmd->id));
            if ($c === null) {
                throw new CategoryNotFoundException($cmd->id);
            }
            if ($cmd->name !== null) {
                $c->rename($cmd->name);
            }
            if ($cmd->slug !== null) {
                $newSlug = new Slug($cmd->slug);
                if (! $c->slug()->equals($newSlug)) {
                    if ($this->categories->existsBySlug($newSlug)) {
                        throw new SlugAlreadyExistsException($newSlug->value);
                    }
                    $c->changeSlug($newSlug);
                }
            }
            if ($cmd->description !== null) {
                $c->changeDescription($cmd->description === '' ? null : $cmd->description);
            }
            return CategoryDto::fromDomain($this->categories->save($c));
        });

        $changed = array_filter([
            'name' => $cmd->name, 'slug' => $cmd->slug, 'description' => $cmd->description,
        ], fn ($v) => $v !== null);

        $this->logger->log('categories.updated', new SubjectRef('Category', $dto->id), $changed);

        return $dto;
    }
}
