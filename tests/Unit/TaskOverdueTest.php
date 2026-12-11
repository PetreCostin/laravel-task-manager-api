<?php

namespace Tests\Unit;

use App\Enums\TaskStatus;
use App\Models\Task;
use Tests\TestCase;

/** Domain logic only: the tasks are never saved, so no database is needed. */
class TaskOverdueTest extends TestCase
{
    private function task(string $status, ?string $dueDate): Task
    {
        return new Task(['title' => 'Write tests', 'status' => $status, 'due_date' => $dueDate]);
    }

    public function test_open_task_past_its_due_date_is_overdue(): void
    {
        $this->assertTrue($this->task('todo', now()->subDay()->toDateString())->isOverdue());
        $this->assertTrue($this->task('in_progress', now()->subWeek()->toDateString())->isOverdue());
    }

    public function test_task_due_today_or_later_is_not_overdue(): void
    {
        $this->assertFalse($this->task('todo', now()->toDateString())->isOverdue());
        $this->assertFalse($this->task('todo', now()->addDay()->toDateString())->isOverdue());
    }

    public function test_done_or_undated_tasks_are_never_overdue(): void
    {
        $this->assertFalse($this->task('done', now()->subMonth()->toDateString())->isOverdue());
        $this->assertFalse($this->task('todo', null)->isOverdue());
    }

    public function test_status_is_cast_to_an_enum(): void
    {
        $this->assertSame(TaskStatus::InProgress, $this->task('in_progress', null)->status);
    }
}
