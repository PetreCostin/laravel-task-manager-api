<?php

namespace App\Http\Controllers\Api;

use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ProjectController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $projects = $request->user()->projects()
            ->withCount('tasks')
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return ProjectResource::collection($projects);
    }

    public function store(ProjectRequest $request): JsonResponse
    {
        $project = $request->user()->projects()->create($request->validated());

        return (new ProjectResource($project))->response()->setStatusCode(201);
    }

    public function show(Project $project): ProjectResource
    {
        Gate::authorize('view', $project);

        return new ProjectResource($project->loadCount('tasks'));
    }

    public function update(ProjectRequest $request, Project $project): ProjectResource
    {
        Gate::authorize('update', $project);
        $project->update($request->validated());

        return new ProjectResource($project->loadCount('tasks'));
    }

    public function destroy(Project $project): Response
    {
        Gate::authorize('delete', $project);
        $project->delete();

        return response()->noContent();
    }

    /** Task counts per status, overdue tasks and completion rate. */
    public function stats(Project $project): JsonResponse
    {
        Gate::authorize('view', $project);

        $byStatus = $project->tasks()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = collect(TaskStatus::cases())
            ->mapWithKeys(fn (TaskStatus $s) => [$s->value => (int) ($byStatus[$s->value] ?? 0)]);
        $total = $counts->sum();

        return response()->json([
            'data' => [
                'total' => $total,
                'by_status' => $counts,
                'overdue' => $project->tasks()->overdue()->count(),
                'completion_rate' => $total > 0 ? round($counts['done'] / $total * 100, 1) : 0.0,
            ],
        ]);
    }
}
