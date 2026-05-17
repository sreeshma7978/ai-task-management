<form method="GET" action="{{ route('tasks.index') }}" class="filter-bar">
    <label class="search-control">
        <span class="sr-only">Search tasks</span>
        <input name="search" value="{{ request('search') }}" placeholder="Search Filter Task">
    </label>
    <select name="status" onchange="this.form.submit()">
        <option value="">Status</option>
        @foreach ($statuses as $status)
            <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
        @endforeach
    </select>
    @php
        $selectedAssignee = request('assigned_to', auth()->user()->isAdmin() ? '' : auth()->id());
    @endphp
    @if (auth()->user()->isAdmin())
        <select name="assigned_to" onchange="this.form.submit()">
            <option value="" @selected($selectedAssignee === '')>All Users</option>
            @foreach (($filterUsers ?? collect([auth()->user()])) as $filterUser)
                <option value="{{ $filterUser->id }}" @selected((string) $selectedAssignee === (string) $filterUser->id)>
                    {{ $filterUser->name }}
                </option>
            @endforeach
        </select>
    @else
        <select disabled>
            <option selected>{{ auth()->user()->name }}</option>
        </select>
    @endif
    <select name="priority" onchange="this.form.submit()">
        <option value="">Priority</option>
        @foreach ($priorities as $priority)
            <option value="{{ $priority->value }}" @selected(request('priority') === $priority->value)>{{ $priority->label() }}</option>
        @endforeach
    </select>
</form>
<p class="filter-caption">Filter User Task</p>
