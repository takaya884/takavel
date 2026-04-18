<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use Content\Application\DTO\CategoryDto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property-read CategoryDto $resource */
class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $c = $this->resource;
        return [
            'id'              => $c->id,
            'name'            => $c->name,
            'slug'            => $c->slug,
            'description'     => $c->description,
            'articles_count'  => $c->articlesCount,
            'created_at'      => $c->createdAt,
            'updated_at'      => $c->updatedAt,
        ];
    }
}
