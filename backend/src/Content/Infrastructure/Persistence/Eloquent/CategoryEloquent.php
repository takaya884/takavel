<?php

declare(strict_types=1);

namespace Content\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CategoryEloquent extends Model
{
    protected $table = 'categories';
    protected $fillable = ['name', 'slug', 'description'];

    public function articles(): HasMany
    {
        return $this->hasMany(ArticleEloquent::class, 'category_id');
    }
}
