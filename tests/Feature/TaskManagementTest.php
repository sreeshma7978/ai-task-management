<?php

namespace Tests\Feature;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_task_and_ai_summary_is_generated(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $assignee = User::factory()->create();

        $response = $this->actingAs($admin)->post(route('tasks.store'), [
            'title' => 'Critical API Launch',
            'description' => 'Critical launch work for the public API task module.',
            'priority' => TaskPriority::High->value,
            'status' => TaskStatus::Pending->value,
            'due_date' => '2026-06-01',
            'assigned_to' => $assignee->id,
        ]);

        $task = Task::query()->firstOrFail();

        $response->assertRedirect(route('tasks.index'));
        $this->assertNotNull($task->ai_summary);
        $this->assertSame(TaskPriority::High, $task->ai_priority);
    }

    public function test_user_cannot_view_unassigned_task(): void
    {
        $user = User::factory()->create(['role' => UserRole::User->value]);
        $otherUser = User::factory()->create();
        $task = Task::factory()->create(['assigned_to' => $otherUser->id]);

        $this->actingAs($user)
            ->get(route('tasks.show', $task))
            ->assertForbidden();
    }

    public function test_api_status_endpoint_returns_resource(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['assigned_to' => $user->id]);

        $this->actingAs($user)
            ->patchJson("/api/tasks/{$task->id}/status", ['status' => TaskStatus::Completed->value])
            ->assertOk()
            ->assertJsonPath('data.status', TaskStatus::Completed->value);
    }
}
