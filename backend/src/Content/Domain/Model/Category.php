<?php

declare(strict_types=1);

namespace Content\Domain\Model;

use Content\Domain\ValueObject\CategoryId;
use Content\Domain\ValueObject\Slug;

final class Category
{
    private function __construct(
        private ?CategoryId $id,
        private string $name,
        private Slug $slug,
        private ?string $description,
        private ?\DateTimeImmutable $createdAt,
        private ?\DateTimeImmutable $updatedAt,
    ) {
        $this->assertName($name);
    }

    public static function create(string $name, Slug $slug, ?string $description = null): self
    {
        return new self(null, $name, $slug, $description, null, null);
    }

    public static function reconstitute(
        CategoryId $id,
        string $name,
        Slug $slug,
        ?string $description,
        ?\DateTimeImmutable $createdAt,
        ?\DateTimeImmutable $updatedAt,
    ): self {
        return new self($id, $name, $slug, $description, $createdAt, $updatedAt);
    }

    public function rename(string $name): void
    {
        $this->assertName($name);
        $this->name = $name;
    }

    public function changeSlug(Slug $slug): void
    {
        $this->slug = $slug;
    }

    public function changeDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function id(): ?CategoryId { return $this->id; }
    public function name(): string { return $this->name; }
    public function slug(): Slug { return $this->slug; }
    public function description(): ?string { return $this->description; }
    public function createdAt(): ?\DateTimeImmutable { return $this->createdAt; }
    public function updatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    private function assertName(string $name): void
    {
        $len = mb_strlen($name);
        if ($len < 1 || $len > 100) {
            throw new \InvalidArgumentException('Category name must be 1-100 chars');
        }
    }
}
