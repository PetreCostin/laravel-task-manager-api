<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    public function test_user_lists_only_their_own_projects_with_task_counts(): void
    {
        $mine = Project::factory()->for($this->user, 'owner')->create();
        Task::factory()->count(3)->for($mine)->create();
        Project::factory()->create(); // someone else's

        $this->getJson('/api/projects')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mine->id)
            ->assertJsonPath('data.0.tasks_count', 3)
            ->assertJsonStructure(['data', 'links', 'meta' => ['current_page', 'total']]);
    }

    public function test_user_can_create_update_and_delete_a_project(): void
    {
        $id = $this->postJson('/api/projects', ['name' => 'Licenta', 'description' => 'Banking app'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Licenta')
            ->json('data.id');

        $this->patchJson("/api/projects/{$id}", ['name' => 'Licenta 2028'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Licenta 2028')
            ->assertJsonPath('data.description', 'Banking app');

        $this->deleteJson("/api/projects/{$id}")->assertNoContent();
        $this->assertDatabaseMissing('projects', ['id' => $id]);
    }

    public function test_project_name_is_required(): void
    {
        $this->postJson('/api/projects', [])->assertUnprocessable()->assertJsonValidationErrors('name');
    }

    public function test_other_users_projects_look_like_they_do_not_exist(): void
    {
        $other = Project::factory()->create();

        $this->getJson("/api/projects/{$other->id}")->assertNotFound();
        $this->patchJson("/api/projects/{$other->id}", ['name' => 'hacked'])->assertNotFound();
        $this->deleteJson("/api/projects/{$other->id}")->assertNotFound();
        $this->assertDatabaseHas('projects', ['id' => $other->id, 'name' => $other->name]);
    }

    public function test_deleting_a_project_deletes_its_tasks(): void
    {
        $project = Project::factory()->for($this->user, 'owner')->create();
        Task::factory()->count(2)->for($project)->create();

        $this->deleteJson("/api/projects/{$project->id}")->assertNoContent();
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_stats_summarize_tasks(): void
    {
        $project = Project::factory()->for($this->user, 'owner')->create();
        Task::factory()->count(2)->for($project)->create();
        Task::factory()->count(1)->for($project)->overdue()->create();
        Task::factory()->count(1)->for($project)->done()->create();

        $this->getJson("/api/projects/{$project->id}/stats")
            ->assertOk()
            ->assertExactJson(['data' => [
                'total' => 4,
                'by_status' => ['todo' => 3, 'in_progress' => 0, 'done' => 1],
                'overdue' => 1,
                'completion_rate' => 25,
            ]]);
    }
}
