@extends('layouts.admin')
@section('title', 'মিডিয়া')
@section('content')
    <div class="page-head">
        <h1>মিডিয়া লাইব্রেরি</h1>
        <span class="muted" id="media-stats">{{ bn_digits($count) }} টি ছবি · {{ \Illuminate\Support\Number::fileSize($bytes, 1) }}</span>
    </div>
    <p class="hint">সাইটের সব ছবি এখানে থাকে। ছবি টেনে এনে ছেড়ে দিন বা "আপলোড" চাপুন। আপলোডের আগেই ব্রাউজারে ছবি ছোট হয়ে যায়, তাই দ্রুত আপলোড হয় ও সার্ভারে চাপ কম পড়ে।</p>

    @if ($canOptimize)
        <section class="box" id="optimizer">
            <div style="display:flex;gap:1rem;flex-wrap:wrap;align-items:center;justify-content:space-between">
                <div>
                    <b>ছবি অপটিমাইজার</b>
                    <div class="hint" style="margin:0">বর্তমান সেটিং: সর্বোচ্চ {{ bn_digits($settings['width']) }}px চওড়া, কোয়ালিটি {{ bn_digits($settings['quality']) }}।
                        <a href="{{ route('admin.settings.edit') }}#media">বদলান</a> · পুরোনো ছবি এই মাপে ছোট করলে সাইট দ্রুত লোড হয়, ডিস্কও বাঁচে।</div>
                </div>
                <button type="button" class="btn btn--ghost" id="optimize-btn">পুরোনো সব ছবি অপটিমাইজ করুন</button>
            </div>
            <div id="optimize-status" class="hint" hidden></div>
            <progress id="optimize-bar" max="100" value="0" hidden style="width:100%"></progress>
        </section>
    @endif

    <div id="media-app" data-manage="1" data-months='@json($months)'></div>
@endsection
