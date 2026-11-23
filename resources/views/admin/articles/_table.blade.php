{{-- $rows: collection of articles with category & author eager-loaded --}}
<div class="table-wrap">
<table class="table">
    <thead>
        <tr><th>শিরোনাম</th><th>বিভাগ</th><th>লেখক</th><th>স্ট্যাটাস</th><th>তারিখ</th><th></th></tr>
    </thead>
    <tbody>
    @forelse ($rows as $row)
        <tr>
            <td>{{ \Illuminate\Support\Str::limit($row->title, 70) }}</td>
            <td>{{ $row->category->name }}</td>
            <td>{{ $row->author->name }}</td>
            <td><span class="badge badge--{{ $row->status->value }}">{{ $row->status->label() }}</span></td>
            <td>{{ bn_date($row->published_at ?? $row->created_at) }}</td>
            <td class="actions">
                @can('update', $row)
                    <a href="{{ route('admin.articles.edit', $row) }}">সম্পাদনা</a>
                @endcan
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="muted">কোনো সংবাদ নেই।</td></tr>
    @endforelse
    </tbody>
</table>
</div>
