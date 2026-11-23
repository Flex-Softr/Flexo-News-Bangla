<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>সেটআপ সম্পন্ন</title>
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('css/install.css') }}?v={{ filemtime(public_path('css/install.css')) }}">
</head>
<body>
<main class="wiz">
    <section class="card done">
        <div class="tick">✓</div>
        <h1>সেটআপ সম্পন্ন হয়েছে!</h1>
        <p>আপনার নিউজ পোর্টাল তৈরি। অ্যাডমিন হিসেবে লগইন করুন: <b>{{ $email }}</b></p>
        <p class="nav" style="justify-content:center;gap:1rem">
            <a class="btn btn--go" href="{{ $url }}/admin/login">অ্যাডমিন প্যানেলে যান</a>
            <a class="btn btn--ghost" href="{{ $url }}/">সাইট দেখুন</a>
        </p>
        <h2>এরপর যা করবেন</h2>
        <ol class="todo">
            <li><b>লোগো ও রং:</b> অ্যাডমিন → সাইট সেটিংস।</li>
            <li><b>বিভাগ ও মেনু:</b> অ্যাডমিন → বিভাগ ও মেনু (নাম বদলানো, ক্রম ঠিক করা)।</li>
            <li><b>ফন্ট ও ফটো কার্ড:</b> অ্যাডমিন → ফন্ট / ফটো কার্ড।</li>
            <li><b>Google Analytics ও Search Console:</b> সাইট সেটিংস → SEO ও অ্যানালিটিক্স।</li>
        </ol>
        <p class="hint">নিরাপত্তার জন্য এই সেটআপ পেজ এখন থেকে বন্ধ হয়ে গেছে।</p>
    </section>
</main>
</body>
</html>
