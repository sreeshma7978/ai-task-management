<x-layouts.app :title="$task ? 'Edit Task' : 'Create Task'" :heading="$task ? 'Edit Task' : 'Create Task'" :analytics="$analytics" page-class="detail-page">
    @include('tasks.partials.filters')

    @php
        $selectedPriority = old('priority', $task?->priority?->value ?? 'medium');
    @endphp

    <form method="POST" action="{{ $task ? route('tasks.update', encrypt($task->id)) : route('tasks.store') }}" class="detail-panel edit-panel">
        @csrf
        @if ($task)
            @method('PUT')
        @endif

        <div class="panel-dots">••••</div>
        <h2>{{ old('title', $task?->title ?? '') }}</h2>

        <section class="inner-box">
            <label class="avatar-field">
                <span class="sr-only">Title</span>
                <input name="title" value="{{ old('title', $task?->title) }}" placeholder="e.g. Launch New Campaign" required>
                <img src="{{ asset('images/user-avatar.svg') }}" alt="">
            </label>

            <label>
                <span class="sr-only">Description</span>
                <textarea name="description" rows="5" placeholder="Leave blank to generate with AI">{{ old('description', $task?->description) }}</textarea>
            </label>

            <div class="priority-field">
                <strong>Priority</strong>
                <div class="priority-controls">
                    <select name="priority" required>
                        @foreach ($priorities as $priority)
                            <option value="{{ $priority->value }}" @selected(old('priority', $task?->priority?->value ?? 'medium') === $priority->value)>{{ $priority->label() }}</option>
                        @endforeach
                    </select>
                    <span @class(['priority-toggle', 'active' => $selectedPriority === 'low'])>Low</span>
                    <span @class(['priority-toggle', 'active' => $selectedPriority === 'medium'])>Medium</span>
                    <span @class(['priority-toggle', 'active' => $selectedPriority === 'high'])>High</span>
                </div>
                <div class="segmented">
                    @foreach ($priorities as $priority)
                        <span @class(['selected' => $priority->value === $selectedPriority])>{{ $priority->value === 'medium' ? '+ ' : ($priority->value === 'high' ? '+ ' : '') }}{{ $priority->label() }}</span>
                    @endforeach
                </div>
            </div>

            <label>
                <span class="sr-only">Status</span>
                <select name="status" required>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(old('status', $task?->status?->value ?? 'pending') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </label>

            <label class="date-input">
                <span class="sr-only">Due date</span>
                <input type="date" name="due_date" value="{{ old('due_date', $task?->due_date?->toDateString()) }}" required min="{{ now()->toDateString() }}">
            </label>

            <label class="assignee-field">
                Assign To
                <select name="assigned_to" required>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected((int) old('assigned_to', $task?->assigned_to ?? auth()->id()) === $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
                <img src="{{ asset('images/user-avatar.svg') }}" alt="">
            </label>
        </section>

        @if ($errors->any())
            <div class="form-error">{{ $errors->first() }}</div>
        @endif

        <button type="submit" class="save-button">@if($task)Save Changes @else Save @endif</button>
    </form>
</x-layouts.app>
