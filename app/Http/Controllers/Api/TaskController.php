<?php

namespace App\Http\Controllers\Api;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    private const SORTABLE = ['due_date', 'created_at', 'priority', 'title'];

    public function index(Request $request, Project $project): AnonymousResourceCollection
    {
        Gate::authorize('view', $project);

        $filters = $request->validate([
            'status' => ['sometimes', Rule::enum(TaskStatus::class)],
            'priority' => ['sometimes', Rule::enum(TaskPriority::class)],
            'overdue' => ['sometimes', 'boolean'],
            'search' => ['sometimes', 'string', 'max:100'],
            'sort' => ['sometimes', 'string', 'regex:/^-?('.implode('|', self::SORTABLE).')$/'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = $project->tasks()
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['priority'] ?? null, fn ($q, $priority) => $q->where('priority', $priority))
            ->when($request->boolean('overdue'), fn ($q) => $q->overdue())
            ->when($filters['search'] ?? null, fn ($q, $term) => $q->where('title', 'like', "%{$term}%"));

        $this->applySort($query, $filters['sort'] ?? '-created_at');

        return TaskResource::collection($query->paginate($filters['per_page'] ?? 15)->withQueryString());
    }

    public function store(StoreTaskRequest $request, Project $project): JsonResponse
    {
        Gate::authorize('update', $project);
        $task = $project->tasks()->create($request->validated());

        return (new TaskResource($task->refresh()))->response()->setStatusCode(201);
    }

    public function show(Project $project, Task $task): TaskResource
    {
        Gate::authorize('view', $project);

        return new TaskResource($task);
    }

    public function update(UpdateTaskRequest $request, Project $project, Task $task): TaskResource
    {
        Gate::authorize('update', $project);
        $task->update($request->validated());

        return new TaskResource($task);
    }

    public function destroy(Project $project, Task $task): Response
    {
        Gate::authorize('update', $project);
        $task->delete();

        return response()->noContent();
    }

    private function applySort($query, string $sort): void
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        if ($column === 'priority') {
            // Sort by importance, not alphabetically.
            $cases = collect(TaskPriority::cases())
                ->map(fn (TaskPriority $p) => "WHEN '{$p->value}' THEN {$p->weight()}")
                ->implode(' ');
            $query->orderByRaw("CASE priority {$cases} END {$direction}");
        } else {
            $query->orderBy($column, $direction);
        }
        $query->orderBy('id');
    }
}
