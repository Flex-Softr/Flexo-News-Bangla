@extends('layouts.admin')
@section('title', 'বার্তা')

@section('content')
    <div class="page-head">
        <h1>বার্তা</h1>
        <div class="tabs">
            <a href="{{ route('admin.inbox.index') }}" @class(['is-active' => ! $type && ! $unreadOnly])>সব</a>
            <a href="{{ route('admin.inbox.index', ['unread' => 1]) }}" @class(['is-active' => $unreadOnly])>অপঠিত</a>
            <a href="{{ route('admin.inbox.index', ['type' => 'news']) }}" @class(['is-active' => $type === 'news'])>খবর</a>
            <a href="{{ route('admin.inbox.index', ['type' => 'contact']) }}" @class(['is-active' => $type === 'contact'])>যোগাযোগ</a>
        </div>
    </div>
    <p class="muted">সাইটের "খবর পাঠান" ও "যোগাযোগ" ফর্মে পাঠকদের পাঠানো বার্তা। ইমেইলে খবর পেতে সাইট সেটিংসে ইমেইল (যোগাযোগ) ও SMTP দিন।</p>

    <form method="get" class="filters">
        @if ($type)<input type="hidden" name="type" value="{{ $type }}">@endif
        @if ($unreadOnly)<input type="hidden" name="unread" value="1">@endif
        @include('partials.date-range', ['from' => request('from'), 'to' => request('to'), 'submit' => true])
        <button class="btn btn--ghost" type="submit">ফিল্টার</button>
    </form>

    <div class="table-wrap">
    <table class="table">
        <thead><tr><th>ধরন</th><th>প্রেরক</th><th>বিষয়</th><th>সময়</th><th></th></tr></thead>
        <tbody>
        @forelse ($items as $item)
            <tr @class(['is-unread' => $item->read_at === null])>
                <td><span class="badge {{ $item->type === 'news' ? 'badge--pending' : 'badge--draft' }}">{{ $item->type_label }}</span></td>
                <td><strong>{{ $item->name }}</strong><br><span class="muted">{{ $item->phone ?: $item->email }}</span></td>
                <td>{{ \Illuminate\Support\Str::limit($item->subject ?: $item->message, 90) }}@if ($item->photos) <span class="muted">· ছবি {{ count($item->photos) }}</span>@endif</td>
                <td class="muted">{{ bn_datetime($item->created_at) }}</td>
                <td class="actions">
                    <a href="{{ route('admin.inbox.show', $item) }}">খুলুন</a>
                    <form method="post" action="{{ route('admin.inbox.destroy', $item) }}" onsubmit="return confirm('মুছে ফেলবেন?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="link-danger">মুছুন</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">কোনো বার্তা নেই।</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    {{ $items->links() }}
@endsection
