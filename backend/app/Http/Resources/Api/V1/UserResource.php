<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use IdentityAccess\Application\DTO\UserDto;
use IdentityAccess\Infrastructure\Persistence\Eloquent\UserEloquent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read UserDto|UserEloquent $resource
 */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $r = $this->resource;

        if ($r instanceof UserDto) {
            return [
                'id'                => $r->id,
                'name'              => $r->name,
                'email'             => $r->email,
                'role'              => $r->role,
                'email_verified_at' => $r->emailVerifiedAt,
                'created_at'        => $r->createdAt,
                'updated_at'        => $r->updatedAt,
            ];
        }

        // UserEloquent の場合（/auth/me と /auth/login）
        return [
            'id'                => (int) $r->id,
            'name'              => (string) $r->name,
            'email'             => (string) $r->email,
            'role'              => (string) $r->role,
            'email_verified_at' => $r->email_verified_at?->toIso8601ZuluString(),
            'created_at'        => $r->created_at?->toIso8601ZuluString(),
            'updated_at'        => $r->updated_at?->toIso8601ZuluString(),
        ];
    }
}
