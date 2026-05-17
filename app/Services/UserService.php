<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class UserService
{
    public function __construct(private readonly UserRepositoryInterface $users) {}

    public function register(array $data): User
    {
        return $this->users->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => UserRole::User->value,
        ]);
    }

    public function paginated(array $filters = []): LengthAwarePaginator
    {
        return $this->users->paginated($filters);
    }

    public function assignableFor(User $user): Collection
    {
        return $this->users->assignableFor($user);
    }
}
