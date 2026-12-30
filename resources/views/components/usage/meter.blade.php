@props(['percentage', 'exhausted' => false, 'label'])

{{-- How much of an allowance is used. Turns bright when nearly used up, and to the danger colour when nothing is left. --}}
<div role="meter" aria-label="{{ $label }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percentage }}"
    {{ $attributes->merge(['class' => 'h-1.5 overflow-hidden rounded-full bg-line']) }}>
    <div @class([
        'h-full rounded-full',
        'bg-danger' => $exhausted,
        'bg-bright' => !$exhausted && $percentage >= 80,
        'bg-muted' => !$exhausted && $percentage < 80,
    ]) style="width: {{ $percentage }}%"></div>
</div>
