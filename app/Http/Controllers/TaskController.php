<?php

namespace App\Http\Controllers;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Exceptions\AIProviderException;
use App\Http\Requests\TaskStatusRequest;
use App\Http\Requests\TaskStoreRequest;
use App\Http\Requests\TaskUpdateRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Services\TaskService;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function __construct(
        private readonly TaskService $taskService,
        private readonly UserService $userService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Task::class);

        return view('tasks.index', [
            'tasks' => $this->taskService->all($request->only(['search', 'status', 'priority', 'assigned_to']), $request->user()),
            ...$this->sharedViewData($request),
            'priorities' => TaskPriority::cases(),
            'statuses' => TaskStatus::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Task::class);

        return view('tasks.form', [
            'task' => null,
            'users' => $this->userService->assignableFor($request->user()),
            ...$this->sharedViewData($request),
            'priorities' => TaskPriority::cases(),
            'statuses' => TaskStatus::cases(),
        ]);
    }

    public function store(TaskStoreRequest $request): RedirectResponse|JsonResponse
    {
        try {
            $task = $this->taskService->store($request->validated());
        } catch (AIProviderException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return back()->withErrors(['ai' => $exception->getMessage()])->withInput();
        }

        if ($request->expectsJson()) {
            return (new TaskResource($task))
                ->response()
                ->setStatusCode(201);
        }

        return redirect()->route('tasks.index')->with('status', 'Task created.');
    }

    public function show(Request $request, string $task): View
    {
        $taskModel = $this->taskService->find($this->taskId($task));
        $this->authorize('view', $taskModel);

        return view('tasks.show', [
            'task' => $taskModel,
            ...$this->sharedViewData($request),
            'priorities' => TaskPriority::cases(),
            'statuses' => TaskStatus::cases(),
        ]);
    }

    public function edit(Request $request, string $task): View
    {
        $taskModel = $this->taskService->find($this->taskId($task));
        $this->authorize('update', $taskModel);

        return view('tasks.form', [
            'task' => $taskModel,
            'users' => $this->userService->assignableFor($request->user()),
            ...$this->sharedViewData($request),
            'priorities' => TaskPriority::cases(),
            'statuses' => TaskStatus::cases(),
        ]);
    }

    public function update(TaskUpdateRequest $request, string $task): RedirectResponse
    {
        $taskId = $this->taskId($task);
        $taskModel = $this->taskService->find($taskId);
        $this->authorize('update', $taskModel);

        try {
            $updated = $this->taskService->update($taskId, $request->validated());
        } catch (AIProviderException $exception) {
            return back()->withErrors(['ai' => $exception->getMessage()])->withInput();
        }

        return redirect()->route('tasks.index')->with('status', 'Task updated.');
    }

    public function destroy(string $task): RedirectResponse
    {
        $taskId = $this->taskId($task);
        $taskModel = $this->taskService->find($taskId);
        $this->authorize('delete', $taskModel);
        $this->taskService->delete($taskId);

        return redirect()->route('tasks.index')->with('status', 'Task deleted.');
    }

    public function apiIndex(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Task::class);

        return TaskResource::collection(
            $this->taskService->all($request->only(['search', 'status', 'priority', 'assigned_to']), $request->user())
        );
    }

    public function apiStore(TaskStoreRequest $request): JsonResponse
    {
        try {
            return (new TaskResource($this->taskService->store($request->validated())))
                ->response()
                ->setStatusCode(201);
        } catch (AIProviderException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }
    }

    public function updateStatus(TaskStatusRequest $request, int $task): TaskResource
    {
        $taskModel = $this->taskService->find($task);
        $this->authorize('update', $taskModel);

        return new TaskResource($this->taskService->updateStatus($task, $request->validated('status')));
    }

    public function aiSummary(int $task): TaskResource
    {
        $taskModel = $this->taskService->find($task);
        $this->authorize('view', $taskModel);

        return new TaskResource($taskModel);
    }

    public function refreshAiSummary(string $task): RedirectResponse
    {
        $taskId = $this->taskId($task);
        $taskModel = $this->taskService->find($taskId);
        $this->authorize('update', $taskModel);
        try {
            $this->taskService->refreshAiSummary($taskId);
        } catch (AIProviderException $exception) {
            return back()->withErrors(['ai' => $exception->getMessage()]);
        }

        return back()->with('status', 'AI summary refreshed.');
    }

    private function taskId(string $task): int
    {
        if (ctype_digit($task)) {
            return (int) $task;
        }

        return (int) Crypt::decrypt($task);
    }

    private function sharedViewData(Request $request): array
    {
        return [
            'analytics' => $this->taskService->analytics($request->user()),
            'filterUsers' => $this->userService->assignableFor($request->user()),
        ];
    }
}
