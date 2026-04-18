<?php

declare(strict_types=1);

namespace Audit\Infrastructure\Persistence;

use Audit\Domain\Model\ActivityLog;
use Audit\Domain\Repository\ActivityLogRepository;
use Audit\Infrastructure\Persistence\Eloquent\ActivityLogEloquent;
use Audit\Infrastructure\Persistence\Mapper\ActivityLogMapper;
use IdentityAccess\Domain\ValueObject\UserId;

final class EloquentActivityLogRepository implements ActivityLogRepository
{
    public function findById(int $id): ?ActivityLog
    {
        $row = ActivityLogEloquent::find($id);
        return $row ? ActivityLogMapper::toDomain($row) : null;
    }

    public function save(ActivityLog $log): ActivityLog
    {
        $row = new ActivityLogEloquent();
        ActivityLogMapper::applyToEloquent($log, $row);
        $row->created_at = now();
        $row->save();
        return ActivityLogMapper::toDomain($row->refresh());
    }

    public function paginate(
        int $page,
        int $perPage,
        ?UserId $actorId = null,
        ?string $action = null,
        ?string $subjectType = null,
        ?\DateTimeImmutable $from = null,
        ?\DateTimeImmutable $to = null,
        string $sort = '-created_at',
    ): array {
        $query = ActivityLogEloquent::query();

        if ($actorId !== null) {
            $query->where('user_id', $actorId->value);
        }
        if ($action !== null && $action !== '') {
            $actions = array_map('trim', explode(',', $action));
            $query->whereIn('action', $actions);
        }
        if ($subjectType !== null && $subjectType !== '') {
            $query->where('subject_type', $subjectType);
        }
        if ($from !== null) {
            $query->where('created_at', '>=', $from);
        }
        if ($to !== null) {
            $query->where('created_at', '<', $to);
        }

        [$col, $dir] = $this->parseSort($sort);
        $query->orderBy($col, $dir)->orderBy('id', $dir);

        $total = (int) $query->count();
        $rows = $query->offset(($page - 1) * $perPage)->limit($perPage)->get();

        return [
            'items' => $rows->map(fn ($r) => ActivityLogMapper::toDomain($r))->values()->all(),
            'total' => $total,
        ];
    }

    /** @return array{0: string, 1: string} */
    private function parseSort(string $sort): array
    {
        $allowed = ['created_at', 'id', 'action'];
        $direction = 'asc';
        $column = $sort;
        if (str_starts_with($sort, '-')) {
            $direction = 'desc';
            $column = substr($sort, 1);
        }
        if (! in_array($column, $allowed, true)) {
            $column = 'created_at';
            $direction = 'desc';
        }
        return [$column, $direction];
    }
}
