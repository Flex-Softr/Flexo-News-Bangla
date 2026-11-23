<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>লগইন | {{ config('portal.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
</head>
<body class="login">
<form class="login__box" method="post" action="{{ url('/admin/login') }}">
    @csrf
    <h1>{{ config('portal.name') }}</h1>
    <p class="muted">স্টাফ লগইন</p>

    @if ($errors->any())
        <div class="alert alert--err">{{ $errors->first() }}</div>
    @endif

    <label>ইমেইল
        <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
    </label>
    <label>পাসওয়ার্ড
        <input type="password" name="password" required autocomplete="current-password">
    </label>
    <label class="check"><input type="checkbox" name="remember" value="1"> মনে রাখুন</label>
    <button type="submit" class="btn">লগইন</button>
</form>
</body>
</html>
