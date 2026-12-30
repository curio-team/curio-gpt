@props(['name'])

@error($name)
    <p id="{{ $name }}-error" {{ $attributes->merge(['class' => 'mt-1.5 text-[15px] text-danger']) }}>{{ $message }}</p>
@enderror
