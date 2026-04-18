<?php

declare(strict_types=1);

namespace Content\Application\UseCase\Articles;

final readonly class CreateArticleCommand
{
    public function __construct(
        public int $authorId,
        public string $title,
        public string $body,
        public ?int $categoryId = null,
        public ?string $slug = null,
        public string $status = 'draft',
    ) {}
}
