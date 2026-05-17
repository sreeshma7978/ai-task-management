<x-layouts.app title="Task List" heading="Task List" :analytics="$analytics">
    @include('tasks.partials.filters')

    <div class="task-grid">
        @forelse ($tasks as $task)
            <article class="task-card">
                <div class="card-menu">
                    <span class="status-line"><span class="check-dot">✓</span><span class="status-pill">{{ $task->status->label() }}</span></span>
                    <b>••••</b>
                </div>
                <h2>{{ $task->title }}</h2>
                <div class="badges">
                    <span>Status</span>
                    <strong class="priority-{{ $task->priority->value }}">Priority {{ $task->priority->label() }}</strong>
                </div>
                <p class="task-description">{{ $task->description }}</p>
                <dl>
                    <dt>Assigned:</dt><dd>{{ $task->user->name }}</dd>
                    <dt>Due:</dt><dd>{{ $task->due_date?->toDateString() ?? 'No date' }}</dd>
                    <dt>Due Priority</dt><dd class="low-text">{{ $task->ai_priority?->label() ?? $task->priority->label() }}</dd>
                </dl>
                <div class="card-actions">
                    <a class="soft-action" href="{{ route('tasks.edit', encrypt($task->id)) }}">Edit</a>
                    <a class="view-action" href="{{ route('tasks.show', encrypt($task->id)) }}">View</a>
                </div>
            </article>
        @empty
            <div class="empty-panel">No tasks found.</div>
        @endforelse
    </div>

    <div class="app-pagination">
        {{ $tasks->links() }}
    </div>
</x-layouts.app>
