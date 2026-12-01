@extends('layouts.admin')
@section('title', 'বার্তা')

@section('content')
    <div class="page-head">
        <h1>{{ $item->subject ?: $item->type_label.' — '.$item->name }}</h1>
        <a class="btn btn--ghost" href="{{ route('admin.inbox.index') }}">← সব বার্তা</a>
    </div>

    <div class="card inbox-card">
        <p class="muted">
            <span class="badge {{ $item->type === 'news' ? 'badge--pending' : 'badge--draft' }}">{{ $item->type_label }}</span>
            {{ bn_datetime($item->created_at) }}
        </p>
        <dl class="inbox-meta">
            <dt>নাম</dt><dd>{{ $item->name }}</dd>
            @if ($item->phone)<dt>ফোন</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $item->phone) }}">{{ $item->phone }}</a></dd>@endif
            @if ($item->email)<dt>ইমেইল</dt><dd><a href="mailto:{{ $item->email }}">{{ $item->email }}</a></dd>@endif
            @if ($item->location)<dt>স্থান</dt><dd>{{ $item->location }}</dd>@endif
        </dl>
        <div class="inbox-body">{!! nl2br(e($item->message)) !!}</div>

        @if ($item->photos)
            <div class="inbox-photos">
                @foreach ($item->photos as $path)
                    <a href="{{ upload_url($path) }}" target="_blank" rel="noopener"><img src="{{ upload_url($path) }}" alt="" loading="lazy"></a>
                @endforeach
            </div>
        @endif
    </div>

    <form method="post" action="{{ route('admin.inbox.destroy', $item) }}" onsubmit="return confirm('মুছে ফেলবেন?')">
        @csrf @method('DELETE')
        <button type="submit" class="link-danger">এই বার্তা মুছুন</button>
    </form>
@endsection
