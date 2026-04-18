<?php

declare(strict_types=1);

namespace Content\Domain\Model;

use Content\Domain\ValueObject\ArticleId;
use Content\Domain\ValueObject\ArticleStatus;
use Content\Domain\ValueObject\CategoryId;
use Content\Domain\ValueObject\Slug;
use IdentityAccess\Domain\ValueObject\UserId;

final class Article
{
    private function __construct(
        private ?ArticleId $id,
        private UserId $authorId,
        private ?CategoryId $categoryId,
        private string $title,
        private Slug $slug,
        private string $body,
        private ArticleStatus $status,
        private ?\DateTimeImmutable $publishedAt,
        private ?\DateTimeImmutable $createdAt,
        private ?\DateTimeImmutable $updatedAt,
    ) {
        $this->assertTitle($title);
        $this->assertBody($body);
    }

    public static function draft(
        UserId $authorId,
        ?CategoryId $categoryId,
        string $title,
        Slug $slug,
        string $body,
    ): self {
        return new self(
            null, $authorId, $categoryId, $title, $slug, $body,
            ArticleStatus::Draft, null, null, null,
        );
    }

    public static function reconstitute(
        ArticleId $id,
        UserId $authorId,
        ?CategoryId $categoryId,
        string $title,
        Slug $slug,
        string $body,
        ArticleStatus $status,
        ?\DateTimeImmutable $publishedAt,
        ?\DateTimeImmutable $createdAt,
        ?\DateTimeImmutable $updatedAt,
    ): self {
        return new self(
            $id, $authorId, $categoryId, $title, $slug, $body,
            $status, $publishedAt, $createdAt, $updatedAt,
        );
    }

    public function rename(string $title): void
    {
        $this->assertTitle($title);
        $this->title = $title;
    }

    public function changeSlug(Slug $slug): void { $this->slug = $slug; }

    public function changeBody(string $body): void
    {
        $this->assertBody($body);
        $this->body = $body;
    }

    public function changeCategory(?CategoryId $categoryId): void
    {
        $this->categoryId = $categoryId;
    }

    public function publish(?\DateTimeImmutable $now = null): void
    {
        $this->status = ArticleStatus::Published;
        $this->publishedAt = $now ?? new \DateTimeImmutable();
    }

    public function archive(): void
    {
        $this->status = ArticleStatus::Archived;
    }

    public function toDraft(): void
    {
        $this->status = ArticleStatus::Draft;
        $this->publishedAt = null;
    }

    public function changeStatus(ArticleStatus $status): void
    {
        if ($status === $this->status) {
            return;
        }
        match ($status) {
            ArticleStatus::Published => $this->publish(),
            ArticleStatus::Archived  => $this->archive(),
            ArticleStatus::Draft     => $this->toDraft(),
        };
    }

    public function id(): ?ArticleId { return $this->id; }
    public function authorId(): UserId { return $this->authorId; }
    public function categoryId(): ?CategoryId { return $this->categoryId; }
    public function title(): string { return $this->title; }
    public function slug(): Slug { return $this->slug; }
    public function body(): string { return $this->body; }
    public function status(): ArticleStatus { return $this->status; }
    public function publishedAt(): ?\DateTimeImmutable { return $this->publishedAt; }
    public function createdAt(): ?\DateTimeImmutable { return $this->createdAt; }
    public function updatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    public function isOwnedBy(UserId $userId): bool
    {
        return $this->authorId->equals($userId);
    }

    private function assertTitle(string $title): void
    {
        $len = mb_strlen($title);
        if ($len < 1 || $len > 200) {
            throw new \InvalidArgumentException('Title must be 1-200 chars');
        }
    }

    private function assertBody(string $body): void
    {
        if (mb_strlen($body) > 100000) {
            throw new \InvalidArgumentException('Body too long');
        }
    }
}
