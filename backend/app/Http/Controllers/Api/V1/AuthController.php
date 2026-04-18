<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Http\Resources\Api\V1\UserResource;
use Audit\Application\Service\ActivityLogger;
use Audit\Domain\ValueObject\SubjectRef;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(LoginRequest $request, ActivityLogger $logger): JsonResponse
    {
        $credentials = $request->validated();

        if (! $token = Auth::guard('api')->attempt($credentials)) {
            $logger->log('auth.login.failed', null, ['email' => $credentials['email'] ?? null]);
            return response()->json([
                'type'   => 'https://api.example.com/errors/unauthenticated',
                'title'  => 'Unauthorized',
                'status' => 401,
                'detail' => '認証に失敗しました',
            ], 401);
        }

        /** @var \IdentityAccess\Infrastructure\Persistence\Eloquent\UserEloquent $user */
        $user = Auth::guard('api')->user();
        $logger->log('auth.login.succeeded', new SubjectRef('User', (int) $user->id));

        return $this->respondWithToken($token);
    }

    public function me(): JsonResponse
    {
        return response()->json([
            'data' => new UserResource(Auth::guard('api')->user()),
        ]);
    }

    public function logout(): JsonResponse
    {
        Auth::guard('api')->logout();

        return response()->json(null, 204);
    }

    public function refresh(): JsonResponse
    {
        return $this->respondWithToken(Auth::guard('api')->refresh());
    }

    private function respondWithToken(string $token): JsonResponse
    {
        return response()->json([
            'data' => [
                'user'         => new UserResource(Auth::guard('api')->user()),
                'access_token' => $token,
                'token_type'   => 'Bearer',
                'expires_in'   => (int) config('jwt.ttl') * 60,
            ],
        ]);
    }
}
