<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class DomainServiceProvider extends ServiceProvider
{
    /**
     * Domain Repository Interface → Infrastructure 実装 の bind をここに集約する。
     * 具体的な bind は UseCase 実装フェーズで追加していく。
     */
    public array $bindings = [
        // \IdentityAccess\Domain\Repository\UserRepository::class
        //     => \IdentityAccess\Infrastructure\Persistence\EloquentUserRepository::class,
    ];

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        //
    }
}
