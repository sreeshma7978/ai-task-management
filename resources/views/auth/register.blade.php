<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign Up</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="task-app auth-screen">
    <form method="POST" action="{{ route('register') }}" class="login-panel">
        @csrf
        <h1>Create Account</h1>

        <label>
            Name
            <input name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
        </label>

        <label>
            Email
            <input name="email" type="email" value="{{ old('email') }}" required autocomplete="username">
        </label>

        <label>
            Password
            <input name="password" type="password" required minlength="12" autocomplete="new-password">
        </label>
        <p class="password-hint">Use at least 12 characters with uppercase, lowercase, number, and symbol.</p>

        <label>
            Confirm Password
            <input name="password_confirmation" type="password" required minlength="12" autocomplete="new-password">
        </label>

        @if ($errors->any())
            <span class="form-error">{{ $errors->first() }}</span>
        @endif

        <button type="submit" class="primary-action login-action">Sign Up</button>
        <p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Login</a></p>
    </form>
</body>
</html>
