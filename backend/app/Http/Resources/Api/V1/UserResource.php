<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => (int) $this->id,
            'name'              => $this->name,
            'email'             => $this->email,
            'role'              => $this->role,
            'email_verified_at' => optional($this->email_verified_at)?->toIso8601ZuluString(),
            'created_at'        => optional($this->created_at)?->toIso8601ZuluString(),
            'updated_at'        => optional($this->updated_at)?->toIso8601ZuluString(),
        ];
    }
}
