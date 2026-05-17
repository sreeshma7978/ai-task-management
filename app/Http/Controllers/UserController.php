<?php

namespace App\Http\Controllers;

use App\Services\TaskService;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly UserService $users,
        private readonly TaskService $tasks,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('view-users');

        return view('users.index', [
            'users' => $this->users->paginated($request->only('search')),
            'analytics' => $this->tasks->analytics($request->user()),
        ]);
    }
}
