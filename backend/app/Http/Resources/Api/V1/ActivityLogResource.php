<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use Audit\Application\DTO\ActivityLogDto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property-read ActivityLogDto $resource */
class ActivityLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $r = $this->resource;
        return [
            'id'           => $r->id,
            'user_id'      => $r->userId,
            'action'       => $r->action,
            'subject_type' => $r->subjectType,
            'subject_id'   => $r->subjectId,
            'context'      => $r->context,
            'ip'           => $r->ip,
            'user_agent'   => $r->userAgent,
            'created_at'   => $r->createdAt,
        ];
    }
}
