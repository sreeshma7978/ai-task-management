<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use App\Repositories\Contracts\TaskRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class TaskService
{
    public function __construct(
        private readonly TaskRepositoryInterface $tasks,
        private readonly AIService $aiService,
    ) {}

    public function all(array $filters, User $user): LengthAwarePaginator
    {
        return $this->tasks->all($this->scopeFilters($filters, $user));
    }

    public function find(int $id): Task
    {
        return $this->tasks->find($id);
    }

    public function store(array $data): Task
    {
        return DB::transaction(function () use ($data): Task {
            $data['description'] = blank($data['description'] ?? null)
                ? $this->aiService->generateDescription($data)
                : str($data['description'])->squish()->toString();

            $task = $this->tasks->create($data);
            $aiData = $this->aiService->generateSummary($task);

            return $this->tasks->update($task->id, $aiData);
        });
    }

    public function update(int $id, array $data): Task
    {
        return DB::transaction(function () use ($id, $data): Task {
            $existing = $this->tasks->find($id);
            $data = $this->prepareUpdateData($existing, $data);

            if (! $this->hasTaskChanges($existing, $data)) {
                return $existing;
            }

            $task = $this->tasks->update($id, $data);
            $aiData = $this->aiService->generateSummary($task);

            return $this->tasks->update($task->id, $aiData);
        });
    }

    public function updateStatus(int $id, string $status): Task
    {
        return $this->tasks->update($id, ['status' => $status]);
    }

    public function refreshAiSummary(int $id): Task
    {
        return DB::transaction(function () use ($id): Task {
            $task = $this->tasks->find($id);

            return $this->tasks->update($id, $this->aiService->generateSummary($task));
        });
    }

    public function delete(int $id): bool
    {
        return $this->tasks->delete($id);
    }

    public function analytics(User $user): array
    {
        $filters = $this->scopeFilters([], $user);
        $monthly = $this->tasks->monthlyCompletion($filters);

        return [
            'counts' => $this->tasks->counts($filters),
            'monthly' => $this->formatMonthlyCompletion($monthly),
        ];
    }

    private function scopeFilters(array $filters, User $user): array
    {
        if (! $user->isAdmin()) {
            $filters['assigned_to'] = $user->id;
        }

        return array_filter($filters, fn ($value) => filled($value));
    }

    private function formatMonthlyCompletion($monthly): array
    {
        $months = collect(range(5, 0))
            ->map(fn (int $offset) => now()->subMonths($offset));

        $counts = $monthly->keyBy('period');
        $max = max(1, (int) $monthly->max('total'));

        return $months->map(function ($date) use ($counts, $max): array {
            $total = (int) ($counts->get($date->format('Y-m'))->total ?? 0);

            return [
                'label' => $date->format('M'),
                'total' => $total,
                'level' => (int) ceil(($total / $max) * 10),
            ];
        })->all();
    }

    private function prepareUpdateData(Task $task, array $data): array
    {
        $descriptionChanged = array_key_exists('description', $data)
            && filled($data['description'])
            && str($data['description'])->squish()->toString() !== $task->description;

        if ($descriptionChanged) {
            $data['description'] = str($data['description'])->squish()->toString();

            return $data;
        }

        if ($this->hasTaskChanges($task, $data, ignoreDescription: true)) {
            $data['description'] = $this->aiService->generateDescription([
                ...$data,
                'description' => null,
            ]);

            return $data;
        }

        $data['description'] = $task->description;

        return $data;
    }

    private function hasTaskChanges(Task $task, array $data, bool $ignoreDescription = false): bool
    {
        foreach ($data as $field => $value) {
            if ($ignoreDescription && $field === 'description') {
                continue;
            }

            if ($this->normalizeTaskValue($task, $field) !== $this->normalizeInputValue($field, $value)) {
                return true;
            }
        }

        return false;
    }

    private function normalizeTaskValue(Task $task, string $field): ?string
    {
        return match ($field) {
            'priority', 'status' => $task->{$field}?->value,
            'due_date' => $task->due_date?->toDateString(),
            'assigned_to' => (string) $task->assigned_to,
            'description' => str($task->description)->squish()->toString(),
            default => isset($task->{$field}) ? (string) $task->{$field} : null,
        };
    }

    private function normalizeInputValue(string $field, mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return match ($field) {
            'assigned_to' => (string) $value,
            'description' => str($value)->squish()->toString(),
            default => (string) $value,
        };
    }
}
