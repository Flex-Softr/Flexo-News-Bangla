<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>পাসওয়ার্ড রিসেট | {{ setting('site_name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
</head>
<body class="login">
<form class="login__box" method="post" action="{{ route('password.email') }}">
    @csrf
    <h1>{{ setting('site_name') }}</h1>
    <p class="muted">পাসওয়ার্ড রিসেট</p>

    @if (session('status'))<div class="alert alert--ok">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="alert alert--err">{{ $errors->first() }}</div>@endif
    @unless ($mailReady)
        <div class="alert alert--err">এই সাইটে এখনো ইমেইল পাঠানো চালু করা হয়নি। অ্যাডমিনকে বলুন আপনার নতুন পাসওয়ার্ড সেট করে দিতে (স্টাফ → সম্পাদনা)।</div>
    @endunless

    <label>ইমেইল বা ইউজারনেম
        <input type="text" name="login" value="{{ old('login') }}" required autofocus autocapitalize="none" spellcheck="false">
    </label>
    <button type="submit" class="btn">রিসেট লিংক পাঠান</button>
    <p class="login__alt"><a href="{{ route('login') }}">← লগইনে ফিরে যান</a></p>
</form>
<script src="{{ asset('js/passfield.js') }}?v={{ filemtime(public_path('js/passfield.js')) }}"></script>
</body>
</html>
