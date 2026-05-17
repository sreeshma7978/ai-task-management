<x-layouts.app title="Users" heading="Users" :analytics="$analytics">
    <form method="GET" action="{{ route('users.index') }}" class="filter-bar users-filter">
        <label class="search-control">
            <span class="sr-only">Search users</span>
            <input name="search" value="{{ request('search') }}" placeholder="Search Users">
        </label>
        <button type="submit" class="filter-submit">Search</button>
    </form>

    <section class="users-panel">
        @foreach ($users as $user)
            <article class="user-row">
                <div class="avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
                <div>
                    <h2>{{ $user->name }}</h2>
                    <p>{{ $user->email }}</p>
                </div>
                <span>{{ $user->role->value }}</span>
                <strong>{{ $user->tasks_count }} tasks</strong>
            </article>
        @endforeach
    </section>

    <div class="app-pagination">
        {{ $users->links() }}
    </div>
</x-layouts.app>
