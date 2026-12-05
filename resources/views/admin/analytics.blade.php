@extends('layouts.admin')
@section('title', 'অ্যানালিটিক্স')

@section('content')
    @php($max = max(1, $daily->max('views')))
    <div class="page-head">
        <h1>অ্যানালিটিক্স</h1>
    </div>
    <form method="get" class="filters">
        @include('partials.date-range', ['from' => $fromDay, 'to' => $toDay, 'submit' => true])
        <button class="btn btn--ghost" type="submit">দেখুন</button>
    </form>
    <p class="muted">{{ bn_digits($fromDay) }} থেকে {{ bn_digits($toDay) }} ({{ bn_digits($range) }} দিন)</p>

    <div class="stats">
        <div class="stat"><b>{{ bn_digits((int) $totals->views) }}</b><span>পাঠ</span></div>
        <div class="stat"><b>{{ bn_digits((int) $totals->cards) }}</b><span>ফটো কার্ড ডাউনলোড</span></div>
        <div class="stat"><b>{{ bn_digits((int) $totals->shares) }}</b><span>শেয়ার ক্লিক</span></div>
    </div>

    <section class="box">
        <h2>দিনভিত্তিক পাঠ</h2>
        <div class="bars" role="img" aria-label="দিনভিত্তিক পাঠ">
            @foreach ($daily as $d)
                <div class="bars__col" title="{{ $d['day'] }}: {{ $d['views'] }}">
                    <i style="height: {{ max(2, round($d['views'] / $max * 100)) }}%"></i>
                    @if ($range <= 14 || $loop->index % max(1, (int) ceil($range / 12)) === 0)<small>{{ bn_digits(substr($d['day'], 8, 2)) }}/{{ bn_digits(substr($d['day'], 5, 2)) }}</small>@endif
                </div>
            @endforeach
        </div>
    </section>

    <section class="box">
        <h2>সবচেয়ে বেশি পঠিত সংবাদ</h2>
        <table class="table">
            <thead><tr><th>শিরোনাম</th><th>পাঠ</th><th>কার্ড</th><th>শেয়ার</th><th>সর্বমোট পাঠ</th></tr></thead>
            <tbody>
            @forelse ($top as $row)
                <tr><td><a href="{{ route('article.show', $row->id) }}" target="_blank" rel="noopener">{{ \Illuminate\Support\Str::limit($row->title, 70) }}</a></td>
                    <td>{{ bn_digits((int) $row->views) }}</td><td>{{ bn_digits((int) $row->cards) }}</td><td>{{ bn_digits((int) $row->shares) }}</td><td>{{ bn_digits((int) $row->views_count) }}</td></tr>
            @empty
                <tr><td colspan="5">এই সময়ে এখনো কোনো পাঠ রেকর্ড হয়নি। (গণনা শুরু হয় এই ফিচার চালু হওয়ার পর থেকে।)</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>

    <div class="two-col">
        @foreach (['বিভাগ অনুযায়ী' => $byCategory, 'লেখক অনুযায়ী' => $byAuthor] as $title => $rows)
            <section class="box">
                <h2>{{ $title }}</h2>
                <table class="table">
                    <thead><tr><th>নাম</th><th>পাঠ</th><th>কার্ড</th><th>শেয়ার</th></tr></thead>
                    <tbody>
                    @forelse ($rows as $row)
                        <tr><td>{{ $row->label }}</td><td>{{ bn_digits((int) $row->views) }}</td><td>{{ bn_digits((int) $row->cards) }}</td><td>{{ bn_digits((int) $row->shares) }}</td></tr>
                    @empty
                        <tr><td colspan="4">তথ্য নেই</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </section>
        @endforeach
    </div>

    <p class="hint">কোন উৎস (Facebook/Google), দেশ বা ডিভাইস থেকে পাঠক আসছে — তা দেখতে Google Analytics 4 ও Search Console ব্যবহার করুন (সাইট সেটিংস -> SEO ও অ্যানালিটিক্সে সংযুক্ত করুন)।</p>
@endsection
