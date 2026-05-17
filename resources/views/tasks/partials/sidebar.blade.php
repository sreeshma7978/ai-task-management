@php
    $counts = $analytics['counts'] ?? [];
    $monthly = collect($analytics['monthly'] ?? []);
    $totalTasks = max(1, (int) ($counts['total'] ?? 0));
    $ringStats = [
        ['label' => 'Total Tasks', 'value' => (int) ($counts['total'] ?? 0), 'percent' => ($counts['total'] ?? 0) > 0 ? 100 : 0],
        ['label' => 'Completed', 'value' => (int) ($counts['completed'] ?? 0), 'percent' => round(((int) ($counts['completed'] ?? 0) / $totalTasks) * 100)],
        ['label' => 'Pending', 'value' => (int) ($counts['pending'] ?? 0), 'percent' => round(((int) ($counts['pending'] ?? 0) / $totalTasks) * 100)],
        ['label' => 'Urgent', 'value' => (int) ($counts['high_priority'] ?? 0), 'percent' => round(((int) ($counts['high_priority'] ?? 0) / $totalTasks) * 100)],
    ];
    $isListPage = request()->routeIs('tasks.index');
    $isDetailPage = request()->routeIs('tasks.show', 'tasks.edit', 'tasks.create');
    $isUsersPage = request()->routeIs('users.index');
@endphp

<aside class="sidebar-pane">
    <div class="profile-card">
        <div class="profile-top">
            <img class="avatar-img" src="{{ asset('images/user-avatar.svg') }}" alt="{{ auth()->user()->name }}">
            <strong>{{ auth()->user()->name }}</strong>
        </div>
        <nav class="side-nav">
            <a href="{{ route('tasks.index') }}" @class(['active' => $isListPage])>Task List</a>
            <a href="{{ isset($task) ? route('tasks.show', encrypt($task->id)) : route('tasks.index') }}" @class(['active' => $isDetailPage])>Task Details</a>
            @can('view-users')
                <a href="{{ route('users.index') }}" @class(['active' => $isUsersPage])>Users</a>
            @else
                <span>Users <small>(Only visible to Admin)</small></span>
            @endcan
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">Logout</button>
            </form>
        </nav>
        <div class="rings">
            @foreach ($ringStats as $stat)
                <div style="--ring-progress: {{ $stat['percent'] }}%;" title="{{ $stat['label'] }}: {{ $stat['value'] }}">
                    <span>{{ $stat['value'] }}</span>
                    <small>{{ $stat['label'] }}</small>
                </div>
            @endforeach
        </div>
        <p class="mini-title">Monthly Task Completion</p>
        <div class="mini-chart">
            @foreach ($monthly as $month)
                <div data-count="{{ $month['total'] }}" title="{{ $month['total'] }} completed" aria-label="{{ $month['label'] }}: {{ $month['total'] }} completed" tabindex="0">
                    <span class="bar-value">{{ $month['total'] }}</span>
                    <i class="bar-level-{{ $month['level'] }}"></i>
                    <small>{{ $month['label'] }}</small>
                </div>
            @endforeach
        </div>
    </div>

    @isset($task)
        <form method="POST" action="{{ route('tasks.refresh-ai-summary', encrypt($task->id)) }}">
            @csrf
            <button class="ai-refresh" type="submit">Refresh AI Summary <span>⟳</span></button>
        </form>
    @endisset

    <div class="dark-chart">
        <strong>Monthly Task Completion</strong>
        <div class="axis">
            <span>{{ max(1, $monthly->max('total')) }}</span><span>{{ (int) ceil(max(1, $monthly->max('total')) / 2) }}</span><span>0</span>
        </div>
        <div class="large-bars">
            @foreach ($monthly as $month)
                <div data-count="{{ $month['total'] }}" title="{{ $month['total'] }} completed" aria-label="{{ $month['label'] }}: {{ $month['total'] }} completed" tabindex="0">
                    <span class="bar-value">{{ $month['total'] }}</span>
                    <i class="bar-level-{{ $month['level'] }}"></i>
                    <small>{{ $month['label'] }}</small>
                </div>
            @endforeach
        </div>
    </div>
</aside>
