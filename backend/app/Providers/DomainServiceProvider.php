<?php

declare(strict_types=1);

namespace App\Providers;

use App\Policies\ActivityLogPolicy;
use App\Policies\ArticlePolicy;
use App\Policies\CategoryPolicy;
use App\Policies\UserPolicy;
use Audit\Application\Service\ActivityLogger;
use Audit\Domain\Repository\ActivityLogRepository;
use Audit\Infrastructure\Persistence\Eloquent\ActivityLogEloquent;
use Audit\Infrastructure\Persistence\EloquentActivityLogRepository;
use Audit\Infrastructure\Service\LaravelActivityLogger;
use Content\Domain\Repository\ArticleRepository;
use Content\Domain\Repository\CategoryRepository;
use Content\Infrastructure\Persistence\Eloquent\ArticleEloquent;
use Content\Infrastructure\Persistence\Eloquent\CategoryEloquent;
use Content\Infrastructure\Persistence\EloquentArticleRepository;
use Content\Infrastructure\Persistence\EloquentCategoryRepository;
use IdentityAccess\Domain\Repository\UserRepository;
use IdentityAccess\Infrastructure\Persistence\Eloquent\UserEloquent;
use IdentityAccess\Infrastructure\Persistence\EloquentUserRepository;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class DomainServiceProvider extends ServiceProvider
{
    /**
     * Domain Repository Interface → Infrastructure 実装。
     */
    public array $bindings = [
        UserRepository::class        => EloquentUserRepository::class,
        CategoryRepository::class    => EloquentCategoryRepository::class,
        ArticleRepository::class     => EloquentArticleRepository::class,
        ActivityLogRepository::class => EloquentActivityLogRepository::class,
        ActivityLogger::class        => LaravelActivityLogger::class,
    ];

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(UserEloquent::class, UserPolicy::class);
        Gate::policy(CategoryEloquent::class, CategoryPolicy::class);
        Gate::policy(ArticleEloquent::class, ArticlePolicy::class);
        Gate::policy(ActivityLogEloquent::class, ActivityLogPolicy::class);
    }
}
