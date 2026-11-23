<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>সাইট সেটআপ</title>
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('css/install.css') }}?v={{ filemtime(public_path('css/install.css')) }}">
</head>
<body>
<main class="wiz">
    <header class="wiz__head">
        <h1>সাইট সেটআপ</h1>
        <p>৪টি ধাপে আপনার নিউজ পোর্টাল তৈরি হয়ে যাবে। কোনো কোড বা কমান্ড লাগবে না।</p>
        <ol class="steps" id="steps">
            <li data-s="1">সার্ভার চেক</li><li data-s="2">ডাটাবেস</li><li data-s="3">সাইট ও অ্যাডমিন</li><li data-s="4">ইনস্টল</li>
        </ol>
    </header>

    @if ($fatal)<div class="alert alert--err"><b>ইনস্টল হয়নি:</b> {{ $fatal }}</div>@endif
    @if ($errors)<div class="alert alert--err"><ul>@foreach ($errors as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

    <form method="post" action="{{ route('install.store') }}" id="wizard" autocomplete="off">

        {{-- 1 ------------------------------------------------------------------ --}}
        <section class="card" data-step="1">
            <h2>১. সার্ভার ঠিক আছে কিনা</h2>
            @php($bad = collect($checks)->reject(fn ($c) => $c['ok']))
            @if ($bad->isEmpty())
                <p class="alert alert--ok">✓ সার্ভার সম্পূর্ণ প্রস্তুত ({{ bn_digits(count($checks)) }}টি বিষয় পরীক্ষা হয়েছে)।</p>
            @endif
            <ul class="checks">
                @foreach ($bad as $c)
                    <li class="{{ $c['critical'] ? 'bad' : 'warn' }}"><span>{{ $c['critical'] ? '✗' : '!' }}</span> {{ $c['label'] }}<small>{{ $c['hint'] }}</small></li>
                @endforeach
            </ul>
            <details class="adv"><summary>সব পরীক্ষার তালিকা দেখুন</summary>
                <ul class="checks">
                    @foreach ($checks as $c)
                        <li class="{{ $c['ok'] ? 'ok' : ($c['critical'] ? 'bad' : 'warn') }}"><span>{{ $c['ok'] ? '✓' : ($c['critical'] ? '✗' : '!') }}</span> {{ $c['label'] }}</li>
                    @endforeach
                </ul>
            </details>
            @unless ($ok)<p class="alert alert--err">লাল ✗ চিহ্নিত বিষয়গুলো ঠিক করে এই পেজ রিফ্রেশ করুন। (সমাধান প্রতিটির নিচে লেখা আছে।)</p>@endunless
            <div class="nav"><span></span><button type="button" class="btn" data-next @disabled(! $ok)>পরের ধাপ →</button></div>
        </section>

        {{-- 2 ------------------------------------------------------------------ --}}
        <section class="card" data-step="2" hidden>
            <h2>২. ডাটাবেস</h2>
            <p class="hint">cPanel → <b>MySQL® Databases</b> থেকে একটি নতুন ডাটাবেস ও ইউজার বানিয়ে (ইউজারকে ডাটাবেসে <b>ALL PRIVILEGES</b> দিয়ে) তথ্যগুলো এখানে দিন। নাম ও ইউজারের শুরুতে আপনার cPanel ইউজারনেম থাকে (যেমন <code>cpuser_news</code>)।</p>
            <label class="radio"><input type="radio" name="db_driver" value="mysql" @checked(($v['db_driver'] ?? 'mysql') === 'mysql')> MySQL (প্রস্তাবিত)</label>
            <div data-mysql>
                <div class="grid">
                    <label>ডাটাবেসের নাম<input name="db_name" value="{{ $v['db_name'] ?? '' }}" placeholder="cpuser_news"></label>
                    <label>ডাটাবেস ইউজার<input name="db_user" value="{{ $v['db_user'] ?? '' }}" placeholder="cpuser_dbuser"></label>
                    <label>ডাটাবেস পাসওয়ার্ড<input type="password" name="db_password" value="{{ $v['db_password'] ?? '' }}"></label>
                    <label>Host<input name="db_host" value="{{ $v['db_host'] ?? 'localhost' }}"></label>
                    <input type="hidden" name="db_port" value="{{ $v['db_port'] ?? 3306 }}">
                </div>
            </div>
            <details class="adv"><summary>উন্নত: ছোট সাইটের জন্য SQLite (ডাটাবেস সার্ভার ছাড়া)</summary>
                <label class="radio"><input type="radio" name="db_driver" value="sqlite" @checked(($v['db_driver'] ?? '') === 'sqlite')> SQLite ব্যবহার করব (শুধু ছোট বা টেস্ট সাইটে)</label>
            </details>
            <p class="test"><button type="button" class="btn btn--ghost" id="testdb">সংযোগ পরীক্ষা করুন</button> <span id="testmsg" role="status"></span></p>
            <div class="nav"><button type="button" class="btn btn--ghost" data-prev>← আগের ধাপ</button><button type="button" class="btn" data-next>পরের ধাপ →</button></div>
        </section>

        {{-- 3 ------------------------------------------------------------------ --}}
        <section class="card" data-step="3" hidden>
            <h2>৩. সাইট ও অ্যাডমিন</h2>
            <div class="grid">
                <label>সাইটের নাম<input name="site_name" value="{{ $v['site_name'] ?? '' }}" required maxlength="80"></label>
                <label>ট্যাগলাইন (ঐচ্ছিক)<input name="site_tagline" value="{{ $v['site_tagline'] ?? '' }}" maxlength="120"></label>
                <label class="wide">সাইটের ঠিকানা<input name="site_url" value="{{ $v['site_url'] ?? '' }}" required><small>https সহ, শেষে / ছাড়া। (নিজে থেকে ধরা হয়েছে, ঠিক থাকলে বদলাবেন না।)</small></label>
                <label>অ্যাডমিনের নাম<input name="admin_name" value="{{ $v['admin_name'] ?? '' }}" required></label>
                <label>অ্যাডমিনের ইমেইল<input type="email" name="admin_email" value="{{ $v['admin_email'] ?? '' }}" required></label>
                <label>ইউজারনেম<input name="admin_username" value="{{ $v['admin_username'] ?? 'admin' }}" required pattern="[A-Za-z0-9][A-Za-z0-9._\-]{2,29}" autocapitalize="none"><small>ইমেইলের বদলে এটা দিয়েও লগইন করা যাবে।</small></label>
                <label>পাসওয়ার্ড (অন্তত ১০ অক্ষর)<input type="password" name="admin_password" minlength="10" required></label>
                <label>পাসওয়ার্ড আবার<input type="password" name="admin_password_confirmation" minlength="10" required></label>
            </div>
            <label class="check"><input type="checkbox" name="demo" value="1" @checked(! empty($v['demo']))> নমুনা সংবাদ, ভিডিও ও বিজ্ঞাপন দিয়ে শুরু করুন <small>(সাইট কেমন দেখায় বুঝতে সুবিধা; পরে মুছে ফেলা যায়)</small></label>
            <div class="nav"><button type="button" class="btn btn--ghost" data-prev>← আগের ধাপ</button><button type="button" class="btn" data-next>পরের ধাপ →</button></div>
        </section>

        {{-- 4 ------------------------------------------------------------------ --}}
        <section class="card" data-step="4" hidden>
            <h2>৪. ইনস্টল করুন</h2>
            <p>সব তথ্য ঠিক থাকলে নিচের বাটন চাপুন। ১ মিনিটের মতো সময় লাগতে পারে — <b>পেজ বন্ধ বা রিফ্রেশ করবেন না</b>।</p>
            <dl class="sum" id="summary"></dl>
            <div class="nav"><button type="button" class="btn btn--ghost" data-prev>← আগের ধাপ</button><button type="submit" class="btn btn--go" id="go">ইনস্টল শুরু করুন</button></div>
        </section>
    </form>

    <div class="busy" id="busy" hidden><div><i></i><p>ইনস্টল হচ্ছে… একটু অপেক্ষা করুন</p></div></div>
</main>
<script src="{{ asset('js/passfield.js') }}?v={{ filemtime(public_path('js/passfield.js')) }}"></script>
<script src="{{ asset('js/install.js') }}?v={{ filemtime(public_path('js/install.js')) }}"></script>
</body>
</html>
