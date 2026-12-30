@props(['heading', 'help'])

<section {{ $attributes->merge(['class' => 'min-w-0 rounded-[10px] bg-surface p-5 md:p-7']) }}>
    <h2 class="text-lg font-medium">{{ $heading }}</h2>
    <p class="mb-4 text-[15px] text-muted">{{ $help }}</p>
    {{ $slot }}
</section>
