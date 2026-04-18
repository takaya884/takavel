<?php

declare(strict_types=1);

namespace Content\Application\UseCase\Categories;

use Content\Application\DTO\CategoryDto;
use Content\Domain\Exception\SlugAlreadyExistsException;
use Content\Domain\Model\Category;
use Content\Domain\Repository\CategoryRepository;
use Content\Domain\ValueObject\Slug;
use Illuminate\Support\Facades\DB;

final readonly class CreateCategoryHandler
{
    public function __construct(private CategoryRepository $categories) {}

    public function handle(CreateCategoryCommand $cmd): CategoryDto
    {
        return DB::transaction(function () use ($cmd) {
            $slug = $cmd->slug !== null ? new Slug($cmd->slug) : Slug::fromTitle($cmd->name);
            if ($this->categories->existsBySlug($slug)) {
                throw new SlugAlreadyExistsException($slug->value);
            }
            $category = Category::create($cmd->name, $slug, $cmd->description);
            return CategoryDto::fromDomain($this->categories->save($category));
        });
    }
}
