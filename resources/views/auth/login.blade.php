<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="task-app auth-screen">
    <form method="POST" action="{{ route('login') }}" class="login-panel">
        @csrf
        <h1>AI Task Management</h1>

        <label>
            Email
            <input name="email" type="email" value="{{ old('email', 'admin@example.com') }}" required autofocus autocomplete="username">
        </label>

        <label>
            Password
            <input name="password" type="password" value="password" required autocomplete="current-password">
        </label>

        <label class="remember-line">
            <input name="remember" type="checkbox" value="1">
            Remember me
        </label>

        @if ($errors->any())
            <span class="form-error">{{ $errors->first() }}</span>
        @endif

        <button type="submit" class="primary-action login-action">Login</button>
        <p class="auth-switch">New here? <a href="{{ route('register') }}">Create an account</a></p>
    </form>
</body>
</html>
