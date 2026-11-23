@extends('layouts.admin')
@section('title', 'সিস্টেম')

@section('content')
    <div class="page-head"><h1>সিস্টেম</h1></div>

    <div class="stats">
        <div class="stat"><b>{{ $version }}</b><span>পোর্টাল ভার্সন</span></div>
        <div class="stat"><b>{{ $php }}</b><span>PHP ভার্সন</span></div>
        <div class="stat"><b>{{ \App\Services\Installer::isInstalled() ? 'চালু' : '—' }}</b><span>সেটআপ</span></div>
    </div>

    <section class="box">
        <h2>আপডেট ও রক্ষণাবেক্ষণ</h2>
        @if ($pending > 0)
            <p class="alert alert--err">{{ bn_digits($pending) }}টি ডাটাবেস আপডেট বাকি আছে। নিচের বাটন চাপুন।</p>
        @else
            <p class="hint">ডাটাবেস আপ-টু-ডেট ✓</p>
        @endif
        <div style="display:flex;gap:.6rem;flex-wrap:wrap">
            <form method="post" action="{{ route('admin.system.migrate') }}">@csrf<button class="btn" type="submit">ডাটাবেস আপডেট চালান</button></form>
            <form method="post" action="{{ route('admin.system.cache') }}">@csrf<button class="btn btn--ghost" type="submit">ক্যাশ পরিষ্কার করুন</button></form>
            <form method="post" action="{{ route('admin.system.optimize') }}">@csrf<button class="btn btn--ghost" type="submit">সাইট ফাস্ট করুন</button></form>
        </div>
        <p class="hint">গতি অপটিমাইজেশন: <b style="color:{{ $optimized ? '#1d9d57' : '#d98a00' }}">{{ $optimized ? 'চালু আছে ✓' : 'এখনো চালু নেই' }}</b>। <code>.env</code> ফাইল হাতে বদলালে বা কোড ফাইল বদলালে "সাইট ফাস্ট করুন" একবার চাপুন।</p>
        <p class="hint">নতুন ভার্সনের ZIP আপলোড করে ফাইল রিপ্লেস করার পর "ডাটাবেস আপডেট চালান" চাপুন। আপনার ছবি, সেটিংস ও <code>.env</code> অক্ষত থাকে।</p>
    </section>

    <section class="box">
        <h2>ইমেইল (পাসওয়ার্ড রিসেটের জন্য)</h2>
        <p class="hint">অবস্থা: <b style="color:{{ \App\Services\MailConfig::ready() ? '#1d9d57' : '#d98a00' }}">{{ \App\Services\MailConfig::ready() ? 'ইমেইল পাঠানো চালু আছে ✓' : 'এখনো চালু নেই' }}</b>। SMTP তথ্য দিন: <a href="{{ route('admin.settings.edit') }}">সেটিংস → ইমেইল</a>।</p>
        <form method="post" action="{{ route('admin.system.mailtest') }}">@csrf<button class="btn btn--ghost" type="submit">আমার ইমেইলে টেস্ট মেইল পাঠান</button></form>
    </section>

    <section class="box">
        <h2>সার্ভার স্বাস্থ্য</h2>
        <ul style="list-style:none;padding:0;margin:0">
            @foreach ($checks as $c)
                <li style="padding:.25rem 0;border-bottom:1px solid #eef0f3">
                    <b style="color:{{ $c['ok'] ? '#1d9d57' : ($c['critical'] ? '#c8102e' : '#d98a00') }}">{{ $c['ok'] ? '✓' : ($c['critical'] ? '✗' : '!') }}</b> {{ $c['label'] }}
                    @unless ($c['ok'])<small class="hint" style="display:block">{{ $c['hint'] }}</small>@endunless
                </li>
            @endforeach
        </ul>
    </section>
@endsection
