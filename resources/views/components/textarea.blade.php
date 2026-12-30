@props(['name'])

<textarea id="{{ $name }}" name="{{ $name }}" @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
    {{ $attributes->merge(['class' => 'block w-full resize-y rounded-md border border-edge bg-surface px-3.5 py-2.5 leading-relaxed placeholder:text-muted aria-invalid:border-danger']) }}>{{ $slot }}</textarea>
