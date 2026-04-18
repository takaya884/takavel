<?php

use Audit\Domain\Exception\ActivityLogNotFoundException;
use Content\Domain\Exception\ArticleNotFoundException;
use Content\Domain\Exception\CategoryNotFoundException;
use Content\Domain\Exception\SlugAlreadyExistsException;
use IdentityAccess\Domain\Exception\LastAdminRemovalException;
use IdentityAccess\Domain\Exception\UserAlreadyExistsException;
use IdentityAccess\Domain\Exception\UserNotFoundException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->api(prepend: [
            \Illuminate\Http\Middleware\HandleCors::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // ドメイン例外 → RFC 7807 風 JSON にマッピング（API のみ）
        $exceptions->render(function (\Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            [$status, $type, $title, $detail] = match (true) {
                $e instanceof ValidationException         => [422, 'errors/validation', 'Validation Failed', '入力値に誤りがあります'],
                $e instanceof AuthenticationException     => [401, 'errors/unauthenticated', 'Unauthorized', '認証が必要です'],
                $e instanceof AuthorizationException,
                $e instanceof AccessDeniedHttpException   => [403, 'errors/forbidden', 'Forbidden', '権限がありません'],
                $e instanceof UserNotFoundException,
                $e instanceof CategoryNotFoundException,
                $e instanceof ArticleNotFoundException,
                $e instanceof ActivityLogNotFoundException => [404, 'errors/not-found', 'Not Found', $e->getMessage()],
                $e instanceof ModelNotFoundException      => [404, 'errors/not-found', 'Not Found', 'リソースが見つかりません'],
                $e instanceof NotFoundHttpException       => [404, 'errors/not-found', 'Not Found', 'エンドポイントが見つかりません'],
                $e instanceof UserAlreadyExistsException,
                $e instanceof SlugAlreadyExistsException,
                $e instanceof LastAdminRemovalException   => [409, 'errors/conflict', 'Conflict', $e->getMessage()],
                default                                   => [null, null, null, null],
            };

            if ($status === null) {
                return null;
            }

            $body = [
                'type'     => "https://api.example.com/{$type}",
                'title'    => $title,
                'status'   => $status,
                'detail'   => $detail,
                'instance' => $request->getRequestUri(),
                'trace_id' => (string) $request->header('X-Request-Id', ''),
            ];

            if ($e instanceof ValidationException) {
                $body['errors'] = $e->errors();
            }

            return response()->json($body, $status);
        });
    })->create();
