<x-layouts.app title="Task Detail + AI Summary" heading="Task Detail + AI Summary" :analytics="$analytics" page-class="detail-page">
    @include('tasks.partials.filters')

    <article class="detail-panel">
        <div class="panel-dots">••••</div>
        @if ($errors->any())
            <div class="form-error">{{ $errors->first() }}</div>
        @endif
        <h2>{{ $task->title }}</h2>
        <div class="detail-meta">
            <span><em>Status</em> <b>{{ $task->status->label() }}</b></span>
            <span><em>Priority</em> <b>{{ $task->priority->label() }}</b></span>
        </div>

        <section class="inner-box">
            <h3>Description</h3>
            <p><strong>Assigned to:</strong> {{ $task->user->name }}</p>
            <div class="date-row">Due Date: {{ $task->due_date?->toDateString() ?? 'No due date' }}</div>
            <p>{{ $task->description }}</p>
            <div class="summary-box">
                <h3>AI-Generated Summary</h3>
                <p>{{ $task->ai_summary }}</p>
            </div>
            <div class="summary-strip">
                <strong>AI Summary:</strong> {{ $task->ai_summary }} Priority: {{ $task->ai_priority?->label() }}
            </div>
        </section>

        <a href="{{ route('tasks.edit', encrypt($task->id)) }}" class="save-button">Save Changes</a>
    </article>
</x-layouts.app>
