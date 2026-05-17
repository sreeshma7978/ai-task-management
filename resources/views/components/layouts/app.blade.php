@props([
    'title' => 'AI Task Management',
    'heading' => 'Task List',
    'analytics' => ['counts' => [], 'monthly' => []],
    'pageClass' => '',
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="task-app {{ $pageClass }}">
    <main class="app-frame">
        <div class="app-header">
            <h1>{{ $heading }}</h1>
            <a href="{{ route('tasks.create') }}" class="primary-action">+ New Task</a>
        </div>

        @if (session('status'))
            <div class="flash-message">{{ session('status') }}</div>
        @endif

        <div class="workspace">
            <section class="content-pane">
                {{ $slot }}
            </section>

            @auth
                @include('tasks.partials.sidebar', ['analytics' => $analytics])
            @endauth
        </div>
    </main>
</body>
</html>
