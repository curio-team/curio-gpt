@props([
    'heading',
    'help' => null,
])

<section {{ $attributes->merge(['class' => 'flex flex-col gap-3 border-t border-line py-6']) }}>
    <div>
        <h2 class="font-medium">{{ $heading }}</h2>
        @if ($help)
            <p class="mt-1 max-w-2xl text-[15px] text-pretty text-muted">{{ $help }}</p>
        @endif
    </div>
    {{ $slot }}
</section>
