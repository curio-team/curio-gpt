@props(['text', 'term'])

@php
    $parts = $term === '' ? [$text] : preg_split('/(' . preg_quote($term, '/') . ')/iu', $text, flags: PREG_SPLIT_DELIM_CAPTURE);
@endphp

@foreach ($parts ?: [$text] as $index => $part)@if ($index % 2)<mark class="rounded-[3px] bg-deep px-0.5 text-bright">{{ $part }}</mark>@else{{ $part }}@endif
@endforeach
