<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use Content\Application\DTO\ArticleDto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property-read ArticleDto $resource */
class ArticleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $a = $this->resource;
        return [
            'id'           => $a->id,
            'author_id'    => $a->authorId,
            'category_id'  => $a->categoryId,
            'title'        => $a->title,
            'slug'         => $a->slug,
            'body'         => $a->body,
            'status'       => $a->status,
            'published_at' => $a->publishedAt,
            'created_at'   => $a->createdAt,
            'updated_at'   => $a->updatedAt,
        ];
    }
}
