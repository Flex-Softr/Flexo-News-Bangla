@extends('layouts.site')

@section('content')
    <div class="{{ \App\Support\Sidebar::layoutClass('other') }}">
        <article class="layout__main story">
            <nav class="breadcrumb" aria-label="breadcrumb"><a href="{{ route('home') }}">প্রচ্ছদ</a></nav>
            <h1 class="story__title">{{ $title }}</h1>

            @if ($sent)
                <p class="sform-ok" role="status">ধন্যবাদ! আপনার বার্তা পৌঁছে গেছে। প্রয়োজনে আমরা যোগাযোগ করব।</p>
            @else
                @if ($type === 'news')
                    <p>আপনার এলাকার ঘটনা, ছবি বা তথ্য আমাদের জানান। যাচাই করে প্রকাশযোগ্য হলে সংবাদ আকারে প্রকাশ করা হবে।</p>
                @elseif (setting('contact_email') || setting('contact_phone') || setting('contact_address'))
                    <ul class="sform-info">
                        @if (setting('contact_email'))<li>@svg('fas-envelope', 'i') <a href="mailto:{{ setting('contact_email') }}">{{ setting('contact_email') }}</a></li>@endif
                        @if (setting('contact_phone'))<li>@svg('fas-phone', 'i') {{ setting('contact_phone') }}</li>@endif
                        @if (setting('contact_address'))<li>@svg('fas-location-dot', 'i') {{ setting('contact_address') }}</li>@endif
                    </ul>
                @endif

                @if ($errs->any())
                    <div class="sform-err" role="alert">
                        @foreach ($errs->all() as $message)<p>{{ $message }}</p>@endforeach
                    </div>
                @endif

                <form method="post" class="sform" action="{{ $type === 'news' ? route('news.send.store') : route('contact.store') }}" @if ($type === 'news') enctype="multipart/form-data" @endif>
                    <label>আপনার নাম *
                        <input type="text" name="name" value="{{ $old['name'] ?? '' }}" required maxlength="120" autocomplete="name">
                    </label>
                    <label>ফোন {{ $type === 'news' ? '*' : '(ঐচ্ছিক)' }}
                        <input type="tel" name="phone" value="{{ $old['phone'] ?? '' }}" @if ($type === 'news') required @endif maxlength="40" autocomplete="tel">
                    </label>
                    <label>ইমেইল {{ $type === 'news' ? '(ঐচ্ছিক)' : '*' }}
                        <input type="email" name="email" value="{{ $old['email'] ?? '' }}" @if ($type === 'contact') required @endif maxlength="150" autocomplete="email">
                    </label>
                    @if ($type === 'news')
                        <label>খবরের শিরোনাম *
                            <input type="text" name="subject" value="{{ $old['subject'] ?? '' }}" required maxlength="200">
                        </label>
                        <label>ঘটনার স্থান (গ্রাম/ইউনিয়ন/উপজেলা/জেলা)
                            <input type="text" name="location" value="{{ $old['location'] ?? '' }}" maxlength="150">
                        </label>
                    @else
                        <label>বিষয় (ঐচ্ছিক)
                            <input type="text" name="subject" value="{{ $old['subject'] ?? '' }}" maxlength="200">
                        </label>
                    @endif
                    <label>{{ $type === 'news' ? 'বিস্তারিত *' : 'আপনার বার্তা *' }}
                        <textarea name="message" rows="7" required minlength="10" maxlength="5000">{{ $old['message'] ?? '' }}</textarea>
                    </label>
                    @if ($type === 'news')
                        <label>ছবি (সর্বোচ্চ ৩টি, প্রতিটি ৫ MB পর্যন্ত)
                            <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple>
                        </label>
                    @endif

                    {{-- spam traps: humans never see the first one; JS fills the second --}}
                    <div class="sform-trap" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                    <input type="hidden" name="_t" value="" data-ts>
                    <noscript><p class="sform-err">ফর্ম পাঠাতে JavaScript চালু থাকতে হবে।</p></noscript>

                    <button class="btn-card" type="submit">পাঠান</button>
                </form>
            @endif
        </article>
        @if (\App\Support\Sidebar::on('other'))
            <aside class="layout__side">
                @include('partials.sidebar')
            </aside>
        @endif
    </div>
@endsection
