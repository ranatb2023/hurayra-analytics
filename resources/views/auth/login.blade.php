<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Sign in — Hurayra Pet Foods Analytics</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/img/favicon.svg') }}">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-full text-ui-body antialiased">
<main class="login-shell">
    <section aria-labelledby="sign-in" class="login-sheet">
        @include('partials.workspace-brand')

        <h1 id="sign-in" class="ui-page-title mt-8">Sign in</h1>

        @if ($errors->any())
            <p id="login-error" role="alert" class="mt-5 rounded-ui-row border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-[13px] text-rose-700">
                {{ $errors->first() }}
            </p>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="mt-6 grid gap-4">
            @csrf
            <label class="login-field">
                Email
                <input name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                       @if ($errors->any()) aria-invalid="true" aria-describedby="login-error" @endif>
            </label>
            <label class="login-field">
                Password
                <input name="password" type="password" required autocomplete="current-password"
                       @if ($errors->any()) aria-invalid="true" aria-describedby="login-error" @endif>
            </label>
            <label class="dashboard-switch text-[13px]">
                <input type="checkbox" role="switch" name="remember" value="1" class="sr-only" @checked(old('remember'))>
                <span aria-hidden="true" class="dashboard-switch-track"></span>
                <span>Keep me signed in</span>
            </label>
            <button type="submit" class="ui-button-primary mt-2 min-h-11 w-full text-sm">Sign in</button>
        </form>
    </section>
</main>
</body>
</html>
