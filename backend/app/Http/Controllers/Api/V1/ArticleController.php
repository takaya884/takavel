<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreateArticleRequest;
use App\Http\Requests\Api\V1\UpdateArticleRequest;
use App\Http\Resources\Api\V1\ArticleResource;
use Content\Application\UseCase\Articles\CreateArticleCommand;
use Content\Application\UseCase\Articles\CreateArticleHandler;
use Content\Application\UseCase\Articles\DeleteArticleCommand;
use Content\Application\UseCase\Articles\DeleteArticleHandler;
use Content\Application\UseCase\Articles\GetArticleHandler;
use Content\Application\UseCase\Articles\GetArticleQuery;
use Content\Application\UseCase\Articles\ListArticlesHandler;
use Content\Application\UseCase\Articles\ListArticlesQuery;
use Content\Application\UseCase\Articles\UpdateArticleCommand;
use Content\Application\UseCase\Articles\UpdateArticleHandler;
use Content\Infrastructure\Persistence\Eloquent\ArticleEloquent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;

class ArticleController extends Controller
{
    public function index(Request $request, ListArticlesHandler $handler): AnonymousResourceCollection
    {
        $this->authorize('viewAny', ArticleEloquent::class);

        /** @var \IdentityAccess\Infrastructure\Persistence\Eloquent\UserEloquent|null $me */
        $me = Auth::guard('api')->user();
        $role = $me?->role;

        // ロール別にデフォルトの status 絞り込み
        $statuses = $this->resolveVisibleStatuses($role, $request->input('filter.status'));
        $authorId = $role === 'editor' && $request->input('filter.mine') ? (int) $me->id : ($request->input('filter.author_id') !== null ? (int) $request->input('filter.author_id') : null);

        $result = $handler->handle(new ListArticlesQuery(
            page: (int) $request->integer('page', 1),
            perPage: (int) $request->integer('per_page', 20),
            q: $request->input('q'),
            statuses: $statuses,
            authorId: $authorId,
            categoryId: $request->input('filter.category_id') !== null ? (int) $request->input('filter.category_id') : null,
            sort: (string) $request->input('sort', '-created_at'),
        ));

        return ArticleResource::collection($result->items)->additional([
            'meta' => [
                'page' => $result->page,
                'per_page' => $result->perPage,
                'total' => $result->total,
                'total_pages' => $result->totalPages(),
            ],
        ]);
    }

    public function show(int $id, GetArticleHandler $handler): ArticleResource
    {
        $target = ArticleEloquent::findOrFail($id);
        $this->authorize('view', $target);
        return new ArticleResource($handler->handle(new GetArticleQuery($id)));
    }

    public function store(CreateArticleRequest $request, CreateArticleHandler $handler): JsonResponse
    {
        $this->authorize('create', ArticleEloquent::class);

        /** @var \IdentityAccess\Infrastructure\Persistence\Eloquent\UserEloquent $me */
        $me = Auth::guard('api')->user();

        $dto = $handler->handle(new CreateArticleCommand(
            authorId: (int) $me->id,
            title: $request->string('title')->toString(),
            body: $request->string('body')->toString(),
            categoryId: $request->input('category_id') !== null ? (int) $request->input('category_id') : null,
            slug: $request->input('slug'),
            status: (string) $request->input('status', 'draft'),
        ));

        return (new ArticleResource($dto))
            ->response()
            ->setStatusCode(201)
            ->header('Location', "/api/v1/articles/{$dto->id}");
    }

    public function update(int $id, UpdateArticleRequest $request, UpdateArticleHandler $handler): ArticleResource
    {
        $target = ArticleEloquent::findOrFail($id);
        $this->authorize('update', $target);

        $clearCategory = $request->exists('category_id') && $request->input('category_id') === null;
        $dto = $handler->handle(new UpdateArticleCommand(
            id: $id,
            title: $request->input('title'),
            body: $request->input('body'),
            categoryId: ! $clearCategory && $request->input('category_id') !== null ? (int) $request->input('category_id') : null,
            clearCategory: $clearCategory,
            slug: $request->input('slug'),
            status: $request->input('status'),
        ));

        return new ArticleResource($dto);
    }

    public function destroy(int $id, DeleteArticleHandler $handler): JsonResponse
    {
        $target = ArticleEloquent::findOrFail($id);
        $this->authorize('delete', $target);
        $handler->handle(new DeleteArticleCommand($id));
        return response()->json(null, 204);
    }

    /**
     * @return list<string>
     */
    private function resolveVisibleStatuses(?string $role, ?string $requested): array
    {
        if ($role === 'viewer') {
            return ['published'];
        }
        if ($requested !== null && $requested !== '') {
            return [$requested];
        }
        return []; // editor/admin は全件
    }
}
