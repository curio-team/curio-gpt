@props(['name'])

<select id="{{ $name }}" name="{{ $name }}"
    {{ $attributes->merge(['class' => 'min-h-11 max-w-full rounded-md border border-edge bg-surface px-2.5']) }}>
    {{ $slot }}
</select>
