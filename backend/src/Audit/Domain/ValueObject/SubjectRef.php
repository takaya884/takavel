<?php

declare(strict_types=1);

namespace Audit\Domain\ValueObject;

final readonly class SubjectRef
{
    public function __construct(
        public string $type,
        public int $id,
    ) {
        if ($type === '' || mb_strlen($type) > 255) {
            throw new \InvalidArgumentException('Invalid subject_type');
        }
        if ($id < 1) {
            throw new \InvalidArgumentException('Invalid subject_id');
        }
    }
}
