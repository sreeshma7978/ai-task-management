<?php

namespace App\Repositories\Eloquent;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Repositories\Contracts\TaskRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TaskRepository implements TaskRepositoryInterface
{
    public function all(array $filters = []): LengthAwarePaginator
    {
        return $this->baseQuery($filters)
            ->latest()
            ->paginate(10)
            ->withQueryString();
    }

    public function find(int $id): Task
    {
        return Task::query()->with('user')->findOrFail($id);
    }

    public function create(array $data): Task
    {
        $task = Task::query()->create($data);
        $this->flushStatsCache();

        return $task->load('user');
    }

    public function update(int $id, array $data): Task
    {
        $task = $this->find($id);
        $task->update($data);
        $this->flushStatsCache();

        return $task->refresh()->load('user');
    }

    public function delete(int $id): bool
    {
        $deleted = (bool) $this->find($id)->delete();
        $this->flushStatsCache();

        return $deleted;
    }

    public function counts(array $filters = []): array
    {
        $cacheKey = 'task_stats_'.md5(json_encode($filters));

        return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($filters): array {
            $query = $this->baseQuery($filters, withUser: false);

            return [
                'total' => (clone $query)->count(),
                'completed' => (clone $query)->where('status', TaskStatus::Completed->value)->count(),
                'pending' => (clone $query)->where('status', TaskStatus::Pending->value)->count(),
                'high_priority' => (clone $query)->where('priority', TaskPriority::High->value)->count(),
            ];
        });
    }

    public function monthlyCompletion(array $filters = []): Collection
    {
        return $this->baseQuery($filters, withUser: false)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as period, COUNT(*) as total")
            ->where('status', TaskStatus::Completed->value)
            ->where('created_at', '>=', now()->subMonths(5)->startOfMonth())
            ->groupBy(DB::raw("DATE_FORMAT(created_at, '%Y-%m')"))
            ->orderBy('period')
            ->get();
    }

    private function baseQuery(array $filters = [], bool $withUser = true): Builder
    {
        return Task::query()
            ->when($withUser, fn (Builder $query) => $query->with('user'))
            ->filter($filters);
    }

    private function flushStatsCache(): void
    {
        Cache::flush();
    }
}
