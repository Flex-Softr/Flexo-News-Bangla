{{--
    From-date / to-date inputs with one-click presets (আজ, গতকাল, ৭ দিন, ৩০ দিন, এই মাস, গত মাস, এই বছর).
    Include inside a <form>:  @include('partials.date-range', ['from' => request('from'), 'to' => request('to'), 'fromName' => 'from', 'toName' => 'to', 'submit' => true])
      submit = true  -> clicking a preset sends the form straight away
--}}
@php($fromName = $fromName ?? 'from')
@php($toName = $toName ?? 'to')
<div class="daterange" data-daterange @if (! empty($submit)) data-submit @endif>
    <div class="daterange__presets">
        @foreach (['today' => 'আজ', 'yesterday' => 'গতকাল', '7' => '৭ দিন', '30' => '৩০ দিন', 'month' => 'এই মাস', 'lastmonth' => 'গত মাস', 'year' => 'এই বছর'] as $key => $label)
            <button type="button" data-preset="{{ $key }}">{{ $label }}</button>
        @endforeach
    </div>
    <div class="daterange__inputs">
        <label>থেকে <input type="date" name="{{ $fromName }}" value="{{ $from ?? '' }}" max="{{ now()->format('Y-m-d') }}"></label>
        <label>পর্যন্ত <input type="date" name="{{ $toName }}" value="{{ $to ?? '' }}" max="{{ now()->format('Y-m-d') }}"></label>
    </div>
</div>
