<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>নতুন পাসওয়ার্ড | {{ setting('site_name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
</head>
<body class="login">
<form class="login__box" method="post" action="{{ route('password.store') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <h1>{{ setting('site_name') }}</h1>
    <p class="muted">নতুন পাসওয়ার্ড দিন</p>

    @if ($errors->any())<div class="alert alert--err">{{ $errors->first() }}</div>@endif

    <label>ইমেইল
        <input type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="username">
    </label>
    <label>নতুন পাসওয়ার্ড (অন্তত ১০ অক্ষর)
        <input type="password" name="password" required minlength="10" autocomplete="new-password">
    </label>
    <label>পাসওয়ার্ড আবার
        <input type="password" name="password_confirmation" required minlength="10" autocomplete="new-password">
    </label>
    <button type="submit" class="btn">পাসওয়ার্ড বদলান</button>
</form>
<script src="{{ asset('js/passfield.js') }}?v={{ filemtime(public_path('js/passfield.js')) }}"></script>
</body>
</html>
