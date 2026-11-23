{{-- $rows: collection of articles with category & author eager-loaded --}}
<div class="table-wrap">
<table class="table">
    <thead>
        <tr>@if (! empty($bulk))<th class="chk"><input type="checkbox" data-bulk-all aria-label="সব বাছুন"></th>@endif<th>শিরোনাম</th><th>বিভাগ</th><th>লেখক</th><th>স্ট্যাটাস</th><th>তারিখ</th><th></th></tr>
    </thead>
    <tbody>
    @forelse ($rows as $row)
        <tr>
            @if (! empty($bulk))<td class="chk"><input type="checkbox" data-bulk-row value="{{ $row->id }}" aria-label="বাছুন"></td>@endif
            <td>{{ \Illuminate\Support\Str::limit($row->title, 70) }}</td>
            <td>{{ $row->category->name }}</td>
            <td>{{ $row->author->name }}</td>
            <td><span class="badge badge--{{ $row->status->value }}">{{ $row->status->label() }}</span></td>
            <td>{{ bn_date($row->published_at ?? $row->created_at) }}</td>
            <td class="actions">
                @can('update', $row)
                    <a href="{{ route('admin.articles.edit', $row) }}">সম্পাদনা</a>
                @endcan
                @if ($row->is_visible)
                    {{-- Download the photo card; also (re)makes the share-preview image in the background when it is missing or outdated. --}}
                    <button type="button" class="icon-act" title="ফটো কার্ড ডাউনলোড (JPG)" aria-label="ফটো কার্ড ডাউনলোড"
                            data-card-download @if ($row->cardIsStale()) data-card-auto @endif
                            data-card="{{ json_encode($row->cardData(true), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-8 9"/></svg>
                    </button>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="7" class="muted">কোনো সংবাদ নেই।</td></tr>
    @endforelse
    </tbody>
</table>
</div>
