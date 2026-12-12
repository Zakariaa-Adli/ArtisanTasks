<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    // Laravel 13's base Controller no longer includes this trait.
    use AuthorizesRequests;
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:100',
            'status' => 'nullable|in:pending,in_progress,completed',
        ]);

        // Global statistics: one aggregate query over ALL of the current
        // user's tasks, computed before/independently of any search, filter,
        // sort or pagination. Scoped via the tasks() relationship, so other
        // users' tasks (and unassigned legacy tasks) are never counted.
        $statsRow = $request->user()->tasks()
            ->selectRaw("COUNT(*) as total,
                COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) as pending,
                COALESCE(SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END), 0) as in_progress,
                COALESCE(SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END), 0) as completed")
            ->first();

        $stats = [
            'total' => (int) $statsRow->total,
            'pending' => (int) $statsRow->pending,
            'in_progress' => (int) $statsRow->in_progress,
            'completed' => (int) $statsRow->completed,
        ];

        $query = $request->user()->tasks();

        if (!empty($validated['search'])) {
            $search = $validated['search'];

            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        // Sorting: explicit whitelist only. Raw user input is never used as a
        // column name; invalid values safely fall back to the defaults.
        $sortableColumns = ['title', 'status', 'priority', 'due_date', 'created_at'];
        $sort = in_array($request->query('sort'), $sortableColumns, true)
            ? $request->query('sort')
            : 'created_at';

        $direction = in_array($request->query('direction'), ['asc', 'desc'], true)
            ? $request->query('direction')
            : ($sort === 'created_at' ? 'desc' : 'asc');

        if ($sort === 'priority') {
            // Semantic order: low < medium < high (not alphabetical).
            $query->orderByRaw("CASE priority WHEN 'low' THEN 1 WHEN 'medium' THEN 2 WHEN 'high' THEN 3 ELSE 4 END {$direction}");
        } elseif ($sort === 'status') {
            // Workflow order: pending < in_progress < completed.
            $query->orderByRaw("CASE status WHEN 'pending' THEN 1 WHEN 'in_progress' THEN 2 WHEN 'completed' THEN 3 ELSE 4 END {$direction}");
        } elseif ($sort === 'due_date') {
            // Tasks without a due date always sort last.
            $query->orderByRaw('due_date IS NULL ASC')
                ->orderBy('due_date', $direction);
        } else {
            $query->orderBy($sort, $direction);
        }

        // Deterministic secondary key so pagination is stable across pages.
        $query->orderByDesc('id');

        $perPage = in_array($request->query('per_page'), ['10', '25', '50'], true)
            ? (int) $request->query('per_page')
            : 10;

        $tasks = $query->paginate($perPage)->withQueryString();

        return view('tasks.index', compact('tasks', 'stats', 'sort', 'direction'));
    }

    public function create()
    {
        $this->authorize('create', Task::class);

        return view('tasks.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:pending,in_progress,completed',
            'priority' => 'required|in:low,medium,high',
            'due_date' => 'nullable|date',
        ]);

        $this->authorize('create', Task::class);

        // Owner always comes from the session, never from submitted input
        // (user_id is not fillable and not part of the validated data).
        $request->user()->tasks()->create($validated);

        return redirect()
            ->route('tasks.index')
            ->with('success', 'Task created successfully!');
    }

    public function show(Task $task)
    {
        $this->authorize('view', $task);

        return view('tasks.show', compact('task'));
    }

    public function edit(Task $task)
    {
        $this->authorize('update', $task);

        return view('tasks.edit', compact('task'));
    }

    public function update(Request $request, Task $task)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:pending,in_progress,completed',
            'priority' => 'required|in:low,medium,high',
            'due_date' => 'nullable|date',
        ]);

        $this->authorize('update', $task);

        $task->update($validated);

        return redirect()
            ->route('tasks.index')
            ->with('success', 'Task updated successfully!');
    }

    public function destroy(Task $task)
    {
        $this->authorize('delete', $task);

        $task->delete();

        return redirect()
            ->route('tasks.index')
            ->with('success', 'Task deleted successfully!');
    }
}