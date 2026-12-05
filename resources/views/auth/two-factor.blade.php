<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>দুই ধাপে লগইন | {{ setting('site_name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
</head>
<body class="login">
<form class="login__box" method="post" action="{{ route('two-factor.challenge') }}">
    @csrf
    <h1>{{ setting('site_name') }}</h1>
    <p class="muted">অথেনটিকেটর অ্যাপের ৬ সংখ্যার কোড লিখুন</p>
    @if ($errors->any())<div class="alert alert--err">{{ $errors->first() }}</div>@endif
    <label>কোড
        <input type="text" name="code" required autofocus inputmode="numeric" autocomplete="one-time-code" maxlength="20" placeholder="123456">
    </label>
    <button type="submit" class="btn">নিশ্চিত করুন</button>
    <p class="login__alt muted">ফোন হারিয়ে ফেললে সেভ করে রাখা ব্যাকআপ কোড (xxxxx-xxxxx) এখানে লিখুন।</p>
    <p class="login__alt"><a href="{{ route('login') }}">← আবার লগইন</a></p>
</form>
</body>
</html>
