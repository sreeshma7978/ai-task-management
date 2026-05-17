<?php

namespace App\Repositories\Eloquent;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class UserRepository implements UserRepositoryInterface
{
    public function create(array $data): User
    {
        return User::query()->create($data);
    }

    public function paginated(array $filters = []): LengthAwarePaginator
    {
        return User::query()
            ->withCount('tasks')
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();
    }

    public function assignableFor(User $user): Collection
    {
        if (! $user->isAdmin()) {
            return collect([$user]);
        }

        return User::query()->orderBy('name')->get(['id', 'name', 'email']);
    }
}
