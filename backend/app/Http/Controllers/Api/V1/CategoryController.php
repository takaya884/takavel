<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreateCategoryRequest;
use App\Http\Requests\Api\V1\UpdateCategoryRequest;
use App\Http\Resources\Api\V1\CategoryResource;
use Content\Application\UseCase\Categories\CreateCategoryCommand;
use Content\Application\UseCase\Categories\CreateCategoryHandler;
use Content\Application\UseCase\Categories\DeleteCategoryCommand;
use Content\Application\UseCase\Categories\DeleteCategoryHandler;
use Content\Application\UseCase\Categories\GetCategoryHandler;
use Content\Application\UseCase\Categories\GetCategoryQuery;
use Content\Application\UseCase\Categories\ListCategoriesHandler;
use Content\Application\UseCase\Categories\ListCategoriesQuery;
use Content\Application\UseCase\Categories\UpdateCategoryCommand;
use Content\Application\UseCase\Categories\UpdateCategoryHandler;
use Content\Infrastructure\Persistence\Eloquent\CategoryEloquent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoryController extends Controller
{
    public function index(Request $request, ListCategoriesHandler $handler): AnonymousResourceCollection
    {
        $this->authorize('viewAny', CategoryEloquent::class);

        $result = $handler->handle(new ListCategoriesQuery(
            page: (int) $request->integer('page', 1),
            perPage: (int) $request->integer('per_page', 20),
            q: $request->input('q'),
            sort: (string) $request->input('sort', 'name'),
        ));

        return CategoryResource::collection($result->items)->additional([
            'meta' => [
                'page' => $result->page,
                'per_page' => $result->perPage,
                'total' => $result->total,
                'total_pages' => $result->totalPages(),
            ],
        ]);
    }

    public function show(int $id, GetCategoryHandler $handler): CategoryResource
    {
        $target = CategoryEloquent::findOrFail($id);
        $this->authorize('view', $target);
        return new CategoryResource($handler->handle(new GetCategoryQuery($id)));
    }

    public function store(CreateCategoryRequest $request, CreateCategoryHandler $handler): JsonResponse
    {
        $this->authorize('create', CategoryEloquent::class);

        $dto = $handler->handle(new CreateCategoryCommand(
            name: $request->string('name')->toString(),
            slug: $request->input('slug'),
            description: $request->input('description'),
        ));

        return (new CategoryResource($dto))
            ->response()
            ->setStatusCode(201)
            ->header('Location', "/api/v1/categories/{$dto->id}");
    }

    public function update(int $id, UpdateCategoryRequest $request, UpdateCategoryHandler $handler): CategoryResource
    {
        $target = CategoryEloquent::findOrFail($id);
        $this->authorize('update', $target);

        return new CategoryResource($handler->handle(new UpdateCategoryCommand(
            id: $id,
            name: $request->input('name'),
            slug: $request->input('slug'),
            description: $request->input('description'),
        )));
    }

    public function destroy(int $id, DeleteCategoryHandler $handler): JsonResponse
    {
        $target = CategoryEloquent::findOrFail($id);
        $this->authorize('delete', $target);
        $handler->handle(new DeleteCategoryCommand($id));
        return response()->json(null, 204);
    }
}
