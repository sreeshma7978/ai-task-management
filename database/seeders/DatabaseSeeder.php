<?php

namespace Database\Seeders;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\TaskService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $taskService = app(TaskService::class);

        $admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'role' => UserRole::Admin->value,
        ]);

        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'role' => UserRole::User->value,
        ]);

        $tasks = [
            ['Launch New Marketing Campaign', TaskPriority::High, TaskStatus::InProgress],
            ['Develop API Campaign', TaskPriority::High, TaskStatus::InProgress],
            ['Develop API Endpoints', TaskPriority::High, TaskStatus::InProgress],
            ['Recap API Endpoints', TaskPriority::Low, TaskStatus::Pending],
            ['Prepare Release Checklist', TaskPriority::Medium, TaskStatus::Completed],
            ['QA Regression Sweep', TaskPriority::High, TaskStatus::Pending],
        ];

        foreach ($tasks as [$title, $priority, $status]) {
            $taskService->store([
                'title' => $title,
                'description' => null,
                'priority' => $priority->value,
                'status' => $status->value,
                'assigned_to' => $user->id,
                'due_date' => '2024-12-31',
            ]);
        }

        $taskService->store([
            'title' => 'Admin Reporting Review',
            'description' => null,
            'priority' => TaskPriority::Medium->value,
            'status' => TaskStatus::Completed->value,
            'assigned_to' => $admin->id,
        ]);
    }
}
