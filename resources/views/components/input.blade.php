@props(['name' => null, 'id' => null])

<input @if ($name) id="{{ $id ?? $name }}" name="{{ $name }}" @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror @endif
    {{ $attributes->merge(['type' => 'text', 'class' => 'min-h-11 w-full rounded-md border border-edge bg-surface px-3.5 py-2 placeholder:text-muted aria-invalid:border-danger']) }}>
