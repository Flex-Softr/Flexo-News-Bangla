@extends('layouts.admin')
@section('title', 'প্রতিনিধি')

@section('content')
    <div class="page-head">
        <h1>প্রতিনিধি</h1>
        <a class="btn" href="{{ route('admin.reporters.create') }}">+ নতুন প্রতিনিধি</a>
    </div>
    <p class="muted">যাদের পাঠানো সংবাদ ছাপা হয় তাদের নাম, পদবি ও ছবি। সংবাদ লেখার সময় "প্রতিনিধি" ঘর থেকে বাছলে সংবাদের পেজে লগইন করা ব্যক্তির বদলে এই তথ্য দেখাবে। ক্রম বদলাতে ⠿ টানুন।</p>

    <div class="table-wrap">
    <table class="table table--sortable">
        <thead><tr><th></th><th>ছবি</th><th>নাম ও পদবি</th><th>সংবাদ</th><th>অবস্থা</th><th></th></tr></thead>
        <tbody data-sortable data-url="{{ route('admin.reorder', 'reporters') }}">
        @forelse ($reporters as $r)
            <tr data-id="{{ $r->id }}">
                <td class="handle-cell"><x-admin.handle /></td>
                <td><span class="avatar-field__pic">@if ($r->avatar_url)<img src="{{ $r->avatar_url }}" alt="">@else{{ mb_substr($r->name, 0, 1) }}@endif</span></td>
                <td><strong>{{ $r->name }}</strong>@if ($r->designation)<div class="muted">{{ $r->designation }}</div>@endif</td>
                <td>{{ bn_digits($r->articles_count) }}</td>
                <td><span class="badge {{ $r->is_active ? 'badge--published' : 'badge--draft' }}">{{ $r->is_active ? 'সক্রিয়' : 'বন্ধ' }}</span></td>
                <td class="actions">
                    <a href="{{ route('admin.reporters.edit', $r) }}">সম্পাদনা</a>
                    <form method="post" action="{{ route('admin.reporters.destroy', $r) }}" onsubmit="return confirm('মুছে ফেলবেন? এর সংবাদগুলো থাকবে, শুধু প্রতিনিধির নাম সরে যাবে।')">
                        @csrf @method('DELETE')
                        <button type="submit" class="link-danger">মুছুন</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">এখনও কোনো প্রতিনিধি নেই।</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
@endsection
