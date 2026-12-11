<?php

namespace Tests\Unit;

use App\Enums\TaskPriority;
use PHPUnit\Framework\TestCase;

class TaskPriorityTest extends TestCase
{
    public function test_weights_order_priorities_by_importance(): void
    {
        $this->assertGreaterThan(TaskPriority::Medium->weight(), TaskPriority::High->weight());
        $this->assertGreaterThan(TaskPriority::Low->weight(), TaskPriority::Medium->weight());
    }

    public function test_every_priority_has_a_unique_weight(): void
    {
        $weights = array_map(fn (TaskPriority $p) => $p->weight(), TaskPriority::cases());

        $this->assertSame(count($weights), count(array_unique($weights)));
    }
}
