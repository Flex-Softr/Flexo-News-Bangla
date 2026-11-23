@extends('layouts.admin')
@section('title', 'ফটো কার্ড')

@section('content')
    <div class="page-head"><h1>ফটো কার্ড</h1></div>

    <form method="post" action="{{ route('admin.photocard.update') }}" class="form" id="cardform">
        @csrf @method('PUT')
        <section class="box">
            <h2>ডিফল্ট ডিজাইন বেছে নিন</h2>
            <p class="hint">এখানে যেটি সিলেক্ট করবেন, পাঠকের "ফটো কার্ড ডাউনলোড", ড্যাশবোর্ডের আইকন এবং ফেসবুক/হোয়াটসঅ্যাপ শেয়ার প্রিভিউ — সব জায়গায় সেটিই ব্যবহার হবে। প্রিভিউ আপনার সর্বশেষ সংবাদ দিয়ে তৈরি।</p>
            <div class="cardgrid" id="cardgrid" data-sample="{{ json_encode($sample, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">
                @foreach ($templates as $key => $label)
                    <label class="cardopt">
                        <input type="radio" name="card_template" value="{{ $key }}" @checked(old('card_template', setting('card_template')) === $key)>
                        <img data-template="{{ $key }}" alt="{{ $label }}">
                        <strong>{{ $loop->iteration }}. {{ $label }}</strong>
                    </label>
                @endforeach
            </div>
        </section>

        <section class="box">
            <h2>সাইজ, ফন্ট ও লেখা</h2>
            <div class="settings__grid">
                <label>ডাউনলোড সাইজ
                    <select name="card_size" id="card_size">
                        @foreach ($sizes as $v => $l)<option value="{{ $v }}" @selected(old('card_size', setting('card_size')) === $v)>{{ $l }}</option>@endforeach
                    </select>
                </label>
                <label>কার্ডের শিরোনাম ফন্ট
                    <select name="card_font" id="card_font" data-font-select>
                        @foreach ($fonts as $kind => $opts)
                            <optgroup label="{{ $kind }}">
                                @foreach ($opts as $v => $l)<option value="{{ $v }}" data-family="{{ app(\App\Services\FontService::class)->family($v) }}" @selected(old('card_font', setting('card_font')) === $v)>{{ $l }}</option>@endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </label>
                <label>নিচের লেখা (যেমন "বিস্তারিত কমেন্টে")
                    <input type="text" name="card_cta" id="card_cta" maxlength="40" value="{{ old('card_cta', setting('card_cta')) }}">
                </label>
            </div>
            <p class="hint">শেয়ার প্রিভিউ (ফেসবুক ইত্যাদি) সবসময় ১২০০×৬৩০ ল্যান্ডস্কেপে যায়, কারণ ফেসবুক ওই মাপই ঠিকভাবে দেখায়। ডাউনলোড হয় আপনার সিলেক্ট করা সাইজে।</p>
        </section>
        <div class="savebar"><button class="btn" type="submit">ডিফল্ট হিসেবে সংরক্ষণ করুন</button></div>
    </form>
@endsection

@push('scripts')
<script>
(function () {
    var grid = document.getElementById('cardgrid'), base = JSON.parse(grid.dataset.sample), timer;
    function draw() {
        var d = Object.assign({}, base, {
            size: document.getElementById('card_size').value,
            cta: document.getElementById('card_cta').value,
            fontHead: document.getElementById('card_font').selectedOptions[0].dataset.family,
            fontBody: base.fontBody || 'Noto Sans Bengali'
        });
        grid.querySelectorAll('img[data-template]').forEach(function (img) {
            PhotoCard.render(Object.assign({}, d, { template: img.dataset.template }), 0.5).then(function (blob) {
                var old = img.src; img.src = URL.createObjectURL(blob); if (old.indexOf('blob:') === 0) { URL.revokeObjectURL(old); }
            });
        });
    }
    function later() { clearTimeout(timer); timer = setTimeout(draw, 250); }
    ['card_size', 'card_font', 'card_cta'].forEach(function (id) { document.getElementById(id).addEventListener('input', later); });
    window.addEventListener('load', draw);
})();
</script>
@endpush
