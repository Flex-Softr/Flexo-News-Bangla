@extends('layouts.admin')
@section('title', 'ভিডিও')

@section('content')
    <div class="page-head">
        <h1>ভিডিও</h1>
        <a class="btn" href="{{ route('admin.videos.create') }}">+ নতুন ভিডিও</a>
    </div>
    <p class="muted">YouTube/Facebook লিংক দিলেই হবে। ক্রম বদলাতে ⠿ টানুন — হোমের ভিডিও সেকশনে এই ক্রমেই দেখাবে।</p>

    <div class="table-wrap">
    <table class="table table--sortable">
        <thead><tr><th></th><th></th><th>শিরোনাম</th><th>ধরন</th><th>অবস্থা</th><th>হোমে</th><th></th></tr></thead>
        <tbody data-sortable data-url="{{ route('admin.reorder', 'videos') }}">
        @forelse ($videos as $video)
            <tr data-id="{{ $video->id }}">
                <td class="handle-cell"><x-admin.handle /></td>
                <td>@if ($video->thumb_url)<img class="mini-thumb" src="{{ $video->thumb_url }}" alt="" loading="lazy">@endif</td>
                <td><strong>{{ $video->title }}</strong></td>
                <td class="muted">{{ $video->provider === 'youtube' ? 'YouTube' : 'Facebook' }}</td>
                <td><span class="badge {{ $video->is_published ? 'badge--published' : 'badge--draft' }}">{{ $video->is_published ? 'প্রকাশিত' : 'লুকানো' }}</span></td>
                <td>@if ($video->show_on_home)@svg('fas-check', 'i tick')@else<span class=\"muted\">—</span>@endif</td>
                <td class="actions">
                    <a href="{{ route('admin.videos.edit', $video) }}">সম্পাদনা</a>
                    <form method="post" action="{{ route('admin.videos.destroy', $video) }}" onsubmit="return confirm('মুছে ফেলবেন?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="link-danger">মুছুন</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">এখনও কোনো ভিডিও নেই।</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
@endsection
