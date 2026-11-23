@extends('layouts.admin')
@section('title', 'বিজ্ঞাপন')

@section('content')
    <div class="page-head">
        <h1>বিজ্ঞাপন</h1>
        <a class="btn" href="{{ route('admin.ads.create') }}">+ নতুন বিজ্ঞাপন</a>
    </div>
    <p class="muted">প্রতিটি স্থানে (slot) একাধিক বিজ্ঞাপন রাখা যায়। তারিখ দিলে নিজে থেকেই শুরু ও বন্ধ হবে। ক্রম বদলাতে ⠿ টানুন।</p>

    @foreach (\App\Enums\AdSlot::cases() as $slot)
        @php($slotAds = $ads->where('slot', $slot))
        <h2>{{ $slot->label() }} <small class="muted">— {{ $slot->size() }} px · {{ $slot->mode() === 'rotate' ? 'একটি করে ঘুরে ঘুরে' : 'সবগুলো একসাথে' }}</small></h2>
        <div class="table-wrap">
        <table class="table table--sortable">
            <tbody data-sortable data-url="{{ route('admin.reorder', 'ads') }}">
            @forelse ($slotAds as $ad)
                <tr data-id="{{ $ad->id }}">
                    <td class="handle-cell"><x-admin.handle /></td>
                    <td style="width:140px">
                        @if ($ad->type === 'image' && $ad->image_url)<img class="mini-thumb mini-thumb--ad" src="{{ $ad->image_url }}" alt="" loading="lazy">@else<span class="badge">কোড</span>@endif
                    </td>
                    <td><strong>{{ $ad->title }}</strong>
                        <small class="muted">{{ $ad->starts_at ? bn_date($ad->starts_at) : '' }}{{ ($ad->starts_at || $ad->ends_at) ? ' → ' : '' }}{{ $ad->ends_at ? bn_date($ad->ends_at) : '' }}</small></td>
                    <td><span class="badge {{ $ad->status_label === 'চলছে' ? 'badge--published' : 'badge--draft' }}">{{ $ad->status_label }}</span></td>
                    <td class="actions">
                        <a href="{{ route('admin.ads.edit', $ad) }}">সম্পাদনা</a>
                        <form method="post" action="{{ route('admin.ads.destroy', $ad) }}" onsubmit="return confirm('মুছে ফেলবেন?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="link-danger">মুছুন</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td class="muted">এই স্থানে কোনো বিজ্ঞাপন নেই। <a href="{{ route('admin.ads.create', ['slot' => $slot->value]) }}">যোগ করুন</a></td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    @endforeach
@endsection
