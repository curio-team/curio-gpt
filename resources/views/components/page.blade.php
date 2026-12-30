@props([
    'heading',
    'back' => null,
    'backLabel' => null,
    'width' => 'max-w-[70rem]',
])

<div {{ $attributes->merge(['class' => "mx-auto w-full {$width} px-5 pt-8 pb-14 md:px-10 md:pt-10"]) }}>
    @if ($back)
        <a href="{{ $back }}"
            class="mb-2 inline-flex min-h-11 items-center gap-2 text-[15px] text-muted transition-colors hover:text-ink">
            <x-icons.arrow class="size-2.5 -rotate-135" />
            {{ $backLabel }}
        </a>
    @endif

    <div class="mb-7 flex flex-wrap items-center justify-between gap-x-6 gap-y-3">
        <h1 class="min-w-0 text-[1.625rem] leading-tight font-semibold wrap-anywhere">{{ $heading }}</h1>
        {{ $actions ?? '' }}
    </div>

    @if (session('success'))
        <p role="status" class="mb-6 flex items-center gap-3 rounded-md bg-surface px-4 py-3">
            <x-icons.check class="size-4 text-bright" />
            {{ session('success') }}
        </p>
    @endif

    {{ $slot }}
</div>
