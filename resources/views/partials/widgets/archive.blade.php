@unless (request()->routeIs('archive'))
    <section class="widget widget--archive">
        <h2 class="widget__title">আর্কাইভ</h2>
        @include('partials.archive-form')
    </section>
@endunless
