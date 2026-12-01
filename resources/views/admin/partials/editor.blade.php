{{-- Rich text editor (Quill 2, self-hosted). Writes clean HTML into the hidden input #body. --}}
@push('head')
    <link rel="stylesheet" href="{{ asset('vendor/quill/quill.snow.css') }}">
@endpush
@push('scripts')
    <script src="{{ asset('vendor/quill/quill.js') }}"></script>
    <script src="{{ asset('js/editor.js') }}?v={{ filemtime(public_path('js/editor.js')) }}"></script>
@endpush

<label for="body">বিস্তারিত *</label>
<input id="body" type="hidden" name="body" value="{{ old('body', $value ?? '') }}">
<div class="ed" id="ed">
    <div class="ed__toolbar" id="ed-toolbar">
        <span class="ql-formats">
            <button type="button" data-act="undo" title="আনডু (Ctrl+Z)" aria-label="আনডু">↶</button>
            <button type="button" data-act="redo" title="রিডু (Ctrl+Y)" aria-label="রিডু">↷</button>
        </span>
        <span class="ql-formats">
            <button class="ql-header" value="2" title="বড় শিরোনাম" aria-label="শিরোনাম">H2</button>
            <button class="ql-header" value="3" title="ছোট শিরোনাম" aria-label="উপ-শিরোনাম">H3</button>
        </span>
        <span class="ql-formats">
            <button class="ql-bold" title="বোল্ড" aria-label="বোল্ড"></button>
            <button class="ql-italic" title="ইটালিক" aria-label="ইটালিক"></button>
            <button class="ql-underline" title="আন্ডারলাইন" aria-label="আন্ডারলাইন"></button>
            <button class="ql-strike" title="কাটা দাগ" aria-label="কাটা দাগ"></button>
        </span>
        <span class="ql-formats">
            <button class="ql-list" value="bullet" title="বুলেট তালিকা" aria-label="বুলেট তালিকা"></button>
            <button class="ql-list" value="ordered" title="নম্বর তালিকা" aria-label="নম্বর তালিকা"></button>
            <button class="ql-blockquote" title="উদ্ধৃতি" aria-label="উদ্ধৃতি"></button>
        </span>
        <span class="ql-formats">
            <button class="ql-align" value="" title="বাম" aria-label="বামে"></button>
            <button class="ql-align" value="center" title="মাঝে" aria-label="মাঝে"></button>
            <button class="ql-align" value="right" title="ডানে" aria-label="ডানে"></button>
            <button class="ql-align" value="justify" title="জাস্টিফাই" aria-label="জাস্টিফাই"></button>
        </span>
        <span class="ql-formats">
            <button class="ql-link" title="লিংক" aria-label="লিংক"></button>
            <button class="ql-clean" title="ফরম্যাট মুছুন" aria-label="ফরম্যাট মুছুন"></button>
        </span>
        <span class="ql-formats ed__media">
            <button type="button" data-act="images" title="লাইব্রেরি থেকে ছবি (একাধিক বাছা যায়)">@svg('fas-image', 'i') ছবি</button>
            <button type="button" data-act="gallery" title="কয়েকটি ছবি দিয়ে গ্যালারি">@svg('fas-images', 'i') গ্যালারি</button>
            <button type="button" data-act="table" title="টেবিল">@svg('fas-table', 'i') টেবিল</button>
            <button type="button" data-act="video" title="YouTube / Facebook ভিডিও">@svg('fas-circle-play', 'i') ভিডিও</button>
        </span>
        <span class="ql-formats ed__right">
            <button type="button" data-act="full" title="ফুল স্ক্রিন" aria-label="ফুল স্ক্রিন">@svg('fas-expand', 'i')</button>
        </span>
    </div>
    <div class="ed__fig" id="ed-fig" hidden></div>
    <div id="ed-area"></div>
    <div class="ed__foot"><span id="ed-count"></span><span class="muted">ছবি টেনে এনে ছাড়লে বা পেস্ট করলে নিজে আপলোড হবে</span></div>
</div>
