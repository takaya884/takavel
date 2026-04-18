<?php

declare(strict_types=1);

namespace Content\Application\UseCase\Articles;

final readonly class UpdateArticleCommand
{
    public function __construct(
        public int $id,
        public ?string $title = null,
        public ?string $body = null,
        public ?int $categoryId = null,
        public bool $clearCategory = false,
        public ?string $slug = null,
        public ?string $status = null,
    ) {}
}
