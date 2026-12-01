@extends('layouts.admin')
@section('title', 'নোটিফিকেশন')

@section('content')
    <div class="page-head"><h1>পুশ নোটিফিকেশন</h1></div>

    @unless ($enabled)
        <div class="alert alert--err">পুশ বন্ধ আছে (বা OneSignal পদ্ধতি বাছা আছে)। সাইট সেটিংস → পুশ নোটিফিকেশন থেকে "ওয়েব পুশ চালু করুন" টিক দিন ও পদ্ধতি "নিজস্ব" রাখুন।</div>
    @endunless

    <div class="box">
        <h2>অবস্থা</h2>
        <p><strong>{{ bn_digits($subscribers) }}</strong> জন সাবস্ক্রাইবার · টেস্ট ব্রাউজার {{ bn_digits($staff) }}টি</p>
        <p>
            @if ($cronOk) ✅ ক্রন চলছে (শেষ চলা: {{ bn_datetime($cronSeen) }})
            @elseif ($cronSeen) ⚠️ ক্রন থেমে আছে (শেষ চলা: {{ bn_datetime($cronSeen) }})
            @else ⚠️ ক্রন এখনো একবারও চলেনি — নিচের কমান্ডটি cPanel → Cron Jobs-এ বসান।
            @endif
        </p>
        <details><summary>cPanel Cron কমান্ড (প্রতি মিনিট: <code>* * * * *</code>)</summary>
            <pre class="code">cd {{ base_path() }} &amp;&amp; {{ PHP_BINARY }} artisan schedule:run &gt;&gt; /dev/null 2&gt;&amp;1</pre>
            <p class="muted">cron না থাকলেও সংবাদ সেভ করার সময় প্রথম ব্যাচ যায়; বাকিরা ক্রনে যায়।</p>
        </details>
    </div>

    <div class="box">
        <h2>টেস্ট ও সরাসরি বার্তা</h2>
        <p class="muted">প্রথমে এই ব্রাউজারকে টেস্ট ব্রাউজার হিসেবে যোগ করুন, তারপর "শুধু টেস্ট" টিক দিয়ে পাঠিয়ে দেখুন।</p>
        <p><button type="button" class="btn" id="push-reg" data-url="{{ route('admin.push.register') }}">এই ব্রাউজার যোগ করুন (টেস্ট)</button> <span id="push-reg-msg" class="muted"></span></p>
        <form method="post" action="{{ route('admin.push.send') }}" class="form">
            @csrf
            <label>শিরোনাম *<input name="title" maxlength="140" required value="{{ old('title') }}"></label>
            <label>বিবরণ<input name="body" maxlength="240" value="{{ old('body') }}"></label>
            <label>লিংক (ফাঁকা = হোমপেজ)<input type="url" name="url" maxlength="500" value="{{ old('url') }}"></label>
            <label class="check"><input type="checkbox" name="test" value="1" checked> শুধু টেস্ট ব্রাউজারে পাঠান (টিক তুললে সবাইকে যাবে!)</label>
            <button class="btn" type="submit">পাঠান</button>
        </form>
    </div>

    <div class="box">
        <h2>সাম্প্রতিক পুশ</h2>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>শিরোনাম</th><th>অবস্থা</th><th>সফল / ব্যর্থ / মোট</th><th>সময়</th></tr></thead>
            <tbody>
            @forelse ($campaigns as $c)
                <tr>
                    <td>{{ \Illuminate\Support\Str::limit($c->title, 70) }} @if ($c->is_test)<span class="badge badge--draft">টেস্ট</span>@endif</td>
                    <td>{{ ['queued' => 'লাইনে', 'sending' => 'যাচ্ছে', 'done' => 'শেষ'][$c->status] ?? $c->status }}</td>
                    <td>{{ $c->sent }} / {{ $c->failed }} / {{ $c->total }}</td>
                    <td class="muted">{{ bn_datetime($c->created_at) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">এখনো কোনো পুশ পাঠানো হয়নি।</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>

    @if ($enabled)
        <script src="{{ asset('js/push.js') }}" data-manual data-key="{{ app(\App\Services\PushKeys::class)->publicKey() }}"></script>
        <script>
        document.getElementById('push-reg').addEventListener('click', function () {
            var msg = document.getElementById('push-reg-msg'), url = this.dataset.url;
            if (!window.PortalPush) { msg.textContent = 'এই ব্রাউজার পুশ সমর্থন করে না (iPhone-এ হোম স্ক্রিনে যোগ করতে হয়)।'; return; }
            Notification.requestPermission().then(function (p) {
                if (p !== 'granted') { msg.textContent = 'অনুমতি দেওয়া হয়নি।'; return; }
                return PortalPush.subscribe(url, { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }).then(function () { msg.textContent = '✔ যোগ হয়েছে। রিফ্রেশ করলে সংখ্যা বাড়বে।'; });
            }).catch(function (e) { msg.textContent = 'ব্যর্থ: ' + e.message; });
        });
        </script>
    @endif
@endsection
