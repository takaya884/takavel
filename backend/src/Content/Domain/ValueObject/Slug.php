<?php

declare(strict_types=1);

namespace Content\Domain\ValueObject;

final readonly class Slug
{
    public function __construct(public string $value)
    {
        if (! preg_match('/^[a-z0-9-]+$/', $value)) {
            throw new \InvalidArgumentException('Slug must be lowercase alphanumeric with hyphens');
        }
        if (mb_strlen($value) > 220) {
            throw new \InvalidArgumentException('Slug too long');
        }
    }

    public static function fromTitle(string $title): self
    {
        $slug = mb_strtolower($title);
        $slug = preg_replace('/[^a-z0-9]+/u', '-', $slug) ?? '';
        $slug = trim($slug, '-');
        if ($slug === '') {
            $slug = 'untitled-' . substr(bin2hex(random_bytes(4)), 0, 8);
        }
        return new self(substr($slug, 0, 220));
    }

    public function __toString(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
