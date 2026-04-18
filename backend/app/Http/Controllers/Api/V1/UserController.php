<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreateUserRequest;
use App\Http\Requests\Api\V1\UpdateUserRequest;
use App\Http\Resources\Api\V1\UserResource;
use IdentityAccess\Application\UseCase\CreateUser\CreateUserCommand;
use IdentityAccess\Application\UseCase\CreateUser\CreateUserHandler;
use IdentityAccess\Application\UseCase\DeleteUser\DeleteUserCommand;
use IdentityAccess\Application\UseCase\DeleteUser\DeleteUserHandler;
use IdentityAccess\Application\UseCase\GetUser\GetUserHandler;
use IdentityAccess\Application\UseCase\GetUser\GetUserQuery;
use IdentityAccess\Application\UseCase\ListUsers\ListUsersHandler;
use IdentityAccess\Application\UseCase\ListUsers\ListUsersQuery;
use IdentityAccess\Application\UseCase\UpdateUser\UpdateUserCommand;
use IdentityAccess\Application\UseCase\UpdateUser\UpdateUserHandler;
use IdentityAccess\Infrastructure\Persistence\Eloquent\UserEloquent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    public function index(Request $request, ListUsersHandler $handler): AnonymousResourceCollection|JsonResponse
    {
        $this->authorize('viewAny', UserEloquent::class);

        $result = $handler->handle(new ListUsersQuery(
            page: (int) $request->integer('page', 1),
            perPage: (int) $request->integer('per_page', 20),
            q: $request->input('q'),
            role: $request->input('filter.role'),
            sort: (string) $request->input('sort', '-created_at'),
        ));

        return UserResource::collection($result->items)->additional([
            'meta' => [
                'page'        => $result->page,
                'per_page'    => $result->perPage,
                'total'       => $result->total,
                'total_pages' => $result->totalPages(),
            ],
        ]);
    }

    public function show(int $id, GetUserHandler $handler): UserResource
    {
        $target = UserEloquent::findOrFail($id);
        $this->authorize('view', $target);

        $dto = $handler->handle(new GetUserQuery($id));
        return new UserResource($dto);
    }

    public function store(CreateUserRequest $request, CreateUserHandler $handler): JsonResponse
    {
        $this->authorize('create', UserEloquent::class);

        $dto = $handler->handle(new CreateUserCommand(
            name: $request->string('name')->toString(),
            email: $request->string('email')->toString(),
            password: $request->string('password')->toString(),
            role: $request->string('role')->toString(),
        ));

        return (new UserResource($dto))
            ->response()
            ->setStatusCode(201)
            ->header('Location', "/api/v1/users/{$dto->id}");
    }

    public function update(int $id, UpdateUserRequest $request, UpdateUserHandler $handler): UserResource
    {
        $target = UserEloquent::findOrFail($id);
        $this->authorize('update', $target);

        $dto = $handler->handle(new UpdateUserCommand(
            id: $id,
            name: $request->input('name'),
            email: $request->input('email'),
            password: $request->input('password'),
            role: $request->input('role'),
        ));

        return new UserResource($dto);
    }

    public function destroy(int $id, DeleteUserHandler $handler): JsonResponse
    {
        $target = UserEloquent::findOrFail($id);
        $this->authorize('delete', $target);

        $handler->handle(new DeleteUserCommand($id));

        return response()->json(null, 204);
    }
}
