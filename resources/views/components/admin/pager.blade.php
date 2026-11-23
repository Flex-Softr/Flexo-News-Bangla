@props(['paginator'])
{{-- One pager for every dashboard table: "showing 1-20 of 340", rows per page (20/50/100 or any number),
     page numbers, and a jump-to-page box. Filters already in the URL are kept. --}}
@php
    $options = config('portal.pagination.options', [20, 50, 100]);
    $min = (int) config('portal.pagination.min', 5);
    $max = (int) config('portal.pagination.max', 200);
    $per = $paginator->perPage();
    $keep = collect(request()->query())->except(['page', 'per_page'])->all();
    $flat = function (array $arr, string $prefix = '') use (&$flat) {
        $out = [];
        foreach ($arr as $k => $v) {
            $name = $prefix === '' ? $k : $prefix.'['.$k.']';
            is_array($v) ? $out += $flat($v, $name) : $out[$name] = $v;
        }
        return $out;
    };
@endphp

@if ($paginator->total() > 0)
    <div class="pager">
        <form class="pager__bar" method="get" data-pager>
            @foreach ($flat($keep) as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endforeach
            <span class="pager__info">
                {{ bn_digits($paginator->firstItem()) }}–{{ bn_digits($paginator->lastItem()) }} / মোট {{ bn_digits($paginator->total()) }}টি
            </span>
            <label class="pager__per">প্রতি পেজে
                <select data-pager-select>
                    @foreach ($options as $o)
                        <option value="{{ $o }}" @selected($per === $o)>{{ bn_digits($o) }}</option>
                    @endforeach
                    <option value="custom" @selected(! in_array($per, $options, true))>নিজে লিখব…</option>
                </select>
                <input type="number" name="per_page" value="{{ $per }}" min="{{ $min }}" max="{{ $max }}" class="pager__num"
                       data-pager-num @if (in_array($per, $options, true)) hidden @endif aria-label="প্রতি পেজে কতটি">
            </label>
            @if ($paginator->hasPages())
                <label class="pager__jump">পেজ
                    <input type="number" name="page" min="1" max="{{ $paginator->lastPage() }}" value="{{ $paginator->currentPage() }}" class="pager__num" aria-label="পেজ নম্বর">
                    / {{ bn_digits($paginator->lastPage()) }}
                </label>
            @endif
            <button class="btn btn--ghost btn--sm" type="submit">যান</button>
        </form>
        {{ $paginator->links() }}
    </div>
@endif
