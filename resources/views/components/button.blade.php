@props([
    'href' => null,
    'variant' => 'primary',
])

@php
    $classes = \Illuminate\Support\Arr::toCssClasses([
        'inline-flex min-h-11 items-center justify-center gap-2 rounded-md transition-colors disabled:cursor-not-allowed disabled:opacity-50',
        'bg-deep px-5 font-semibold text-bright hover:bg-deep-hover' => $variant === 'primary',
        'border border-edge px-5 text-ink hover:bg-raised' => $variant === 'secondary',
        'px-3 text-muted hover:bg-raised hover:text-ink' => $variant === 'quiet',
        'px-3 text-muted hover:bg-raised hover:text-danger' => $variant === 'danger',
    ]);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'button', 'class' => $classes]) }}>{{ $slot }}</button>
@endif
