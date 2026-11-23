<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>লগইন | {{ setting('site_name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
</head>
<body class="login">
<form class="login__box" method="post" action="{{ url('/admin/login') }}">
    @csrf
    <h1>{{ setting('site_name') }}</h1>
    <p class="muted">স্টাফ লগইন</p>

    @if ($errors->any())
        <div class="alert alert--err">{{ $errors->first() }}</div>
    @endif

    <label>ইমেইল বা ইউজারনেম
        <input type="text" name="login" value="{{ old('login') }}" required autofocus autocomplete="username" autocapitalize="none" spellcheck="false">
    </label>
    <label>পাসওয়ার্ড
        <input type="password" name="password" required autocomplete="current-password">
    </label>
    <label class="check"><input type="checkbox" name="remember" value="1"> মনে রাখুন</label>
    <button type="submit" class="btn">লগইন</button>
    <p class="login__alt"><a href="{{ route('password.request') }}">পাসওয়ার্ড ভুলে গেছেন?</a></p>
    @if (session('status'))<div class="alert alert--ok">{{ session('status') }}</div>@endif
</form>
<script src="{{ asset('js/passfield.js') }}?v={{ filemtime(public_path('js/passfield.js')) }}"></script>
</body>
</html>
