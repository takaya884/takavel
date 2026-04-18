<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ActivityLogResource;
use Audit\Application\UseCase\GetActivityLog\GetActivityLogHandler;
use Audit\Application\UseCase\GetActivityLog\GetActivityLogQuery;
use Audit\Application\UseCase\ListActivityLogs\ListActivityLogsHandler;
use Audit\Application\UseCase\ListActivityLogs\ListActivityLogsQuery;
use Audit\Infrastructure\Persistence\Eloquent\ActivityLogEloquent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;

class ActivityLogController extends Controller
{
    public function index(Request $request, ListActivityLogsHandler $handler): AnonymousResourceCollection
    {
        $this->authorize('viewAny', ActivityLogEloquent::class);

        /** @var \IdentityAccess\Infrastructure\Persistence\Eloquent\UserEloquent $me */
        $me = Auth::guard('api')->user();

        // editor は自分のログのみ強制
        $actorId = $me->role === 'editor'
            ? (int) $me->id
            : ($request->input('filter.user_id') !== null ? (int) $request->input('filter.user_id') : null);

        $result = $handler->handle(new ListActivityLogsQuery(
            page: (int) $request->integer('page', 1),
            perPage: (int) $request->integer('per_page', 20),
            actorId: $actorId,
            action: $request->input('filter.action'),
            subjectType: $request->input('filter.subject_type'),
            from: $request->input('filter.from'),
            to: $request->input('filter.to'),
            sort: (string) $request->input('sort', '-created_at'),
        ));

        return ActivityLogResource::collection($result->items)->additional([
            'meta' => [
                'page'        => $result->page,
                'per_page'    => $result->perPage,
                'total'       => $result->total,
                'total_pages' => $result->totalPages(),
            ],
        ]);
    }

    public function show(int $id, GetActivityLogHandler $handler): ActivityLogResource
    {
        $target = ActivityLogEloquent::findOrFail($id);
        $this->authorize('view', $target);

        return new ActivityLogResource($handler->handle(new GetActivityLogQuery($id)));
    }
}
