@props(['name' => 'location', 'selected' => null, 'root' => null, 'label' => 'এলাকা', 'auto' => false])
{{-- Drop-down levels (বিভাগ → জেলা → উপজেলা → …): picking one opens the next. The deepest pick is sent as `{{ $name }}`.
     public/js/location.js adds the next level when you choose; the levels up to $selected are drawn here. --}}
@php($levels = \App\Models\Location::cascade($selected, $root))
<div class="loccascade" data-loc-cascade data-feed="{{ route('location.feed') }}" @if ($auto) data-auto @endif>
    <input type="hidden" name="{{ $name }}" value="{{ $selected?->id }}" data-value>
    <div class="loccascade__levels" data-levels>
        @foreach ($levels as $level)
            <select aria-label="{{ $label }}" data-level>
                <option value="">— {{ $loop->first && ! $root ? 'সব '.$label : 'সব' }} —</option>
                @foreach ($level['options'] as $opt)
                    <option value="{{ $opt->id }}" @selected($level['selected'] === $opt->id)>{{ $opt->name }}</option>
                @endforeach
            </select>
        @endforeach
    </div>
</div>
