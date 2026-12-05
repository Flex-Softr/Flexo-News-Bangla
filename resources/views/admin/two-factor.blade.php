@extends('layouts.admin')
@section('title', 'দুই ধাপে লগইন')

@section('content')
    <h1>দুই ধাপে লগইন (২-ফ্যাক্টর)</h1>
    <p class="muted">পাসওয়ার্ড চুরি হয়ে গেলেও হ্যাকার ঢুকতে পারবে না, কারণ প্রতিবার আপনার ফোনের অ্যাপের কোড লাগবে। সব অ্যাডমিন ও এডিটরের জন্য চালু রাখা ভালো।</p>

    @if ($codes)
        <div class="box">
            <h2>ব্যাকআপ কোড — এখনই সেভ করুন</h2>
            <p>ফোন হারালে এই কোডগুলো দিয়ে ঢোকা যাবে। প্রতিটি কোড একবারই চলবে। <b>এই পেজ আর দেখাবে না।</b></p>
            <pre style="font-size:1.1rem;line-height:1.8">{{ implode("\n", $codes) }}</pre>
        </div>
    @endif

    @if ($user->hasTwoFactor())
        <div class="box">
            <p>✅ আপনার অ্যাকাউন্টে দুই ধাপে লগইন <b>চালু আছে</b>।</p>
            <form method="post" action="{{ route('admin.two-factor.disable') }}" class="form form--narrow">
                @csrf
                <label>বন্ধ করতে পাসওয়ার্ড দিন
                    <input type="password" name="password" required autocomplete="current-password">
                </label>
                @error('password')<p class="error">{{ $message }}</p>@enderror
                <button class="btn btn--ghost" type="submit">বন্ধ করুন</button>
            </form>
        </div>
    @elseif ($secret)
        <div class="box">
            <ol>
                <li>ফোনে Google Authenticator / Microsoft Authenticator / Authy অ্যাপ খুলুন।</li>
                <li>"নতুন অ্যাকাউন্ট → সেটআপ কী লিখুন" বেছে এই কী-টা দিন: <br><code style="font-size:1.2rem;letter-spacing:.1em;user-select:all">{{ chunk_split($secret, 4, ' ') }}</code></li>
                <li>ফোনে এই পেজ খুললে <a href="{{ $uri }}">এখানে ক্লিক করলে</a> অ্যাপ নিজেই খুলে যেতে পারে।</li>
                <li>অ্যাপে যে ৬ সংখ্যার কোড দেখাবে সেটা নিচে লিখে নিশ্চিত করুন।</li>
            </ol>
            <form method="post" action="{{ route('admin.two-factor.confirm') }}" class="form form--narrow">
                @csrf
                <label>অ্যাপের কোড
                    <input type="text" name="code" required inputmode="numeric" autocomplete="one-time-code" maxlength="10" placeholder="123456">
                </label>
                @error('code')<p class="error">{{ $message }}</p>@enderror
                <button class="btn" type="submit">চালু করুন</button>
            </form>
        </div>
    @else
        <form method="post" action="{{ route('admin.two-factor.start') }}">
            @csrf
            <button class="btn" type="submit">দুই ধাপে লগইন চালু করুন</button>
        </form>
    @endif
@endsection
