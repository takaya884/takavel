<?php

declare(strict_types=1);

namespace Content\Infrastructure\Persistence\Eloquent;

use IdentityAccess\Infrastructure\Persistence\Eloquent\UserEloquent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ArticleEloquent extends Model
{
    use SoftDeletes;

    protected $table = 'articles';
    protected $fillable = [
        'author_id', 'category_id', 'title', 'slug', 'body', 'status', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(UserEloquent::class, 'author_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CategoryEloquent::class, 'category_id');
    }
}
