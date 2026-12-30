@props(['name'])

<input id="{{ $name }}" name="{{ $name }}" type="file" @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
    {{ $attributes->merge(['class' => 'w-full min-w-0 text-[15px] text-muted file:mr-4 file:min-h-11 file:cursor-pointer file:rounded-md file:border file:border-solid file:border-edge file:px-4 file:text-ink file:transition-colors hover:file:bg-raised']) }}>
