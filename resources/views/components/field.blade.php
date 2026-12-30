@props([
    'name',
    'label',
    'help' => null,
])

<div {{ $attributes }}>
    <label for="{{ $name }}" class="mb-1.5 block text-[15px]">{{ $label }}</label>
    @if ($help)
        <p class="mb-3 max-w-2xl text-[15px] text-pretty text-muted">{{ $help }}</p>
    @endif
    {{ $slot }}
    <x-field-error :$name />
</div>
