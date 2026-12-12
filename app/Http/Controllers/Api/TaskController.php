<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TaskController extends Controller
{
    // Laravel 13's base Controller no longer includes this trait.
    use AuthorizesRequests;

    /**
     * GET /api/tasks — list only the authenticated user's tasks.
     * Supports search, status filter, whitelisted sorting and pagination,
     * consistent with the web dashboard.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:100',
            'status' => 'nullable|in:pending,in_progress,completed',
        ]);

        $query = $request->user()->tasks();

        if (! empty($validated['search'])) {
            $search = $validated['search'];
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        // Same whitelist approach as the web dashboard: raw input is never
        // used as a column name; invalid values fall back to defaults.
        $sortable = ['title', 'status', 'priority', 'due_date', 'created_at'];
        $sort = in_array($request->query('sort'), $sortable, true) ? $request->query('sort') : 'created_at';
        $direction = in_array($request->query('direction'), ['asc', 'desc'], true)
            ? $request->query('direction')
            : ($sort === 'created_at' ? 'desc' : 'asc');

        if ($sort === 'priority') {
            $query->orderByRaw("CASE priority WHEN 'low' THEN 1 WHEN 'medium' THEN 2 WHEN 'high' THEN 3 ELSE 4 END {$direction}");
        } elseif ($sort === 'status') {
            $query->orderByRaw("CASE status WHEN 'pending' THEN 1 WHEN 'in_progress' THEN 2 WHEN 'completed' THEN 3 ELSE 4 END {$direction}");
        } elseif ($sort === 'due_date') {
            $query->orderByRaw('due_date IS NULL ASC')->orderBy('due_date', $direction);
        } else {
            $query->orderBy($sort, $direction);
        }

        // Deterministic tiebreaker for stable pagination.
        $query->orderByDesc('id');

        $perPage = in_array($request->query('per_page'), ['10', '25', '50'], true)
            ? (int) $request->query('per_page')
            : 10;

        return TaskResource::collection($query->paginate($perPage)->withQueryString());
    }

    public function store(StoreTaskRequest $request): JsonResponse
    {
        $this->authorize('create', Task::class);

        // Owner from the token only; user_id is never accepted from input.
        $task = $request->user()->tasks()->create($request->validated());

        return (new TaskResource($task))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Task $task): TaskResource
    {
        $this->authorize('view', $task);

        return new TaskResource($task);
    }

    public function update(UpdateTaskRequest $request, Task $task): TaskResource
    {
        $this->authorize('update', $task);

        $task->update($request->validated());

        return new TaskResource($task);
    }

    public function destroy(Task $task): JsonResponse
    {
        $this->authorize('delete', $task);

        $task->delete();

        return response()->json(null, 204);
    }
}
