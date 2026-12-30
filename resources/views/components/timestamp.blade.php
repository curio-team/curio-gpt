@props(['date'])

{{-- Formatted the same way as formatMoment() in dates.js. --}}
@php
    $moment = \Illuminate\Support\Carbon::parse($date);
    $label = $moment->calendar(formats: [
        'sameDay' => '[' . __('app.common.today') . '], LT',
        'lastDay' => '[' . __('app.common.yesterday') . '], LT',
        'lastWeek' => 'dddd, LT',
        'sameElse' => 'LL',
    ]);
@endphp

<time datetime="{{ $moment->toIso8601String() }}" title="{{ $moment->isoFormat('LLLL') }}" {{ $attributes }}>{{ \Illuminate\Support\Str::ucfirst($label) }}</time>
