<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->project = Project::factory()->for($user, 'owner')->create();
    }

    private function url(string $suffix = ''): string
    {
        return "/api/projects/{$this->project->id}/tasks{$suffix}";
    }

    public function test_create_task_with_defaults(): void
    {
        $this->postJson($this->url(), ['title' => 'Write chapter 1'])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Write chapter 1')
            ->assertJsonPath('data.status', 'todo')
            ->assertJsonPath('data.priority', 'medium')
            ->assertJsonPath('data.is_overdue', false);
    }

    public function test_task_validation(): void
    {
        $this->postJson($this->url(), [
            'title' => '',
            'status' => 'blocked',
            'priority' => 'urgent',
            'due_date' => now()->subDay()->toDateString(),
        ])->assertUnprocessable()->assertJsonValidationErrors(['title', 'status', 'priority', 'due_date']);
    }

    public function test_marking_done_sets_completed_at_and_reopening_clears_it(): void
    {
        $task = Task::factory()->for($this->project)->create();

        $this->patchJson($this->url("/{$task->id}"), ['status' => 'done'])
            ->assertOk()
            ->assertJsonPath('data.status', 'done');
        $this->assertNotNull($task->fresh()->completed_at);

        $this->patchJson($this->url("/{$task->id}"), ['status' => 'in_progress'])->assertOk();
        $this->assertNull($task->fresh()->completed_at);
    }

    public function test_filter_by_status_priority_and_search(): void
    {
        Task::factory()->for($this->project)->create(['title' => 'Fix login bug', 'priority' => 'high']);
        Task::factory()->for($this->project)->create(['title' => 'Write docs', 'priority' => 'low']);
        Task::factory()->for($this->project)->done()->create(['title' => 'Setup CI', 'priority' => 'high']);

        $this->getJson($this->url('?status=todo&priority=high'))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Fix login bug');

        $this->getJson($this->url('?search=docs'))
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Write docs');

        $this->getJson($this->url('?status=archived'))->assertUnprocessable();
    }

    public function test_overdue_filter(): void
    {
        Task::factory()->for($this->project)->overdue()->create(['title' => 'Late']);
        Task::factory()->for($this->project)->create(['title' => 'On time']);
        Task::factory()->for($this->project)->done()->create(['due_date' => now()->subWeek()]);

        $this->getJson($this->url('?overdue=1'))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Late')
            ->assertJsonPath('data.0.is_overdue', true);
    }

    public function test_sort_by_priority_uses_importance_not_alphabet(): void
    {
        foreach (['low', 'high', 'medium'] as $priority) {
            Task::factory()->for($this->project)->create(['priority' => $priority]);
        }

        $priorities = collect($this->getJson($this->url('?sort=-priority'))->json('data'))->pluck('priority');
        $this->assertSame(['high', 'medium', 'low'], $priorities->all());
    }

    public function test_pagination(): void
    {
        Task::factory()->count(5)->for($this->project)->create();

        $this->getJson($this->url('?per_page=2&page=3'))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 5)
            ->assertJsonPath('meta.last_page', 3);
    }

    public function test_tasks_are_scoped_to_their_project(): void
    {
        $otherProject = Project::factory()->for($this->project->owner, 'owner')->create();
        $foreignTask = Task::factory()->for($otherProject)->create();

        // The task exists, but not under this project's URL.
        $this->getJson($this->url("/{$foreignTask->id}"))->assertNotFound();
    }

    public function test_cannot_touch_tasks_in_another_users_project(): void
    {
        $task = Task::factory()->create(); // belongs to a different user's project

        $this->getJson("/api/projects/{$task->project_id}/tasks")->assertNotFound();
        $this->deleteJson("/api/projects/{$task->project_id}/tasks/{$task->id}")->assertNotFound();
        $this->assertModelExists($task);
    }

    public function test_delete_task(): void
    {
        $task = Task::factory()->for($this->project)->create();
        $this->deleteJson($this->url("/{$task->id}"))->assertNoContent();
        $this->assertModelMissing($task);
    }
}
