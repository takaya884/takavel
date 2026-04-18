<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\ActivityLogController;
use App\Http\Controllers\Api\V1\ArticleController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // 認証
    Route::prefix('auth')->group(function () {
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');

        Route::middleware('auth:api')->group(function () {
            Route::get('me', [AuthController::class, 'me']);
            Route::post('logout', [AuthController::class, 'logout']);
            Route::post('refresh', [AuthController::class, 'refresh']);
        });
    });

    Route::middleware('auth:api')->group(function () {
        // Users (admin 専用)
        Route::get('users', [UserController::class, 'index']);
        Route::post('users', [UserController::class, 'store']);
        Route::get('users/{id}', [UserController::class, 'show'])->whereNumber('id');
        Route::match(['put', 'patch'], 'users/{id}', [UserController::class, 'update'])->whereNumber('id');
        Route::delete('users/{id}', [UserController::class, 'destroy'])->whereNumber('id');

        // Categories (admin 書込 / 全ロール読込)
        Route::get('categories', [CategoryController::class, 'index']);
        Route::post('categories', [CategoryController::class, 'store']);
        Route::get('categories/{id}', [CategoryController::class, 'show'])->whereNumber('id');
        Route::match(['put', 'patch'], 'categories/{id}', [CategoryController::class, 'update'])->whereNumber('id');
        Route::delete('categories/{id}', [CategoryController::class, 'destroy'])->whereNumber('id');

        // Articles
        Route::get('articles', [ArticleController::class, 'index']);
        Route::post('articles', [ArticleController::class, 'store']);
        Route::get('articles/{id}', [ArticleController::class, 'show'])->whereNumber('id');
        Route::match(['put', 'patch'], 'articles/{id}', [ArticleController::class, 'update'])->whereNumber('id');
        Route::delete('articles/{id}', [ArticleController::class, 'destroy'])->whereNumber('id');

        // Activity Logs (読み取り専用、書き込みはバック UseCase から自動)
        Route::get('activity-logs', [ActivityLogController::class, 'index']);
        Route::get('activity-logs/{id}', [ActivityLogController::class, 'show'])->whereNumber('id');
    });
});
