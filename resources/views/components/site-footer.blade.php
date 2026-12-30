<footer
    {{ $attributes->merge(['class' => 'flex flex-wrap items-center justify-between gap-x-7 border-t border-line px-5 py-3 text-[15px] text-muted md:px-10']) }}>
    <p class="py-1">{{ __('app.about.made_by') }}</p>
    <div class="flex flex-wrap items-center gap-x-6">
        <a href="{{ route('privacy') }}" class="inline-flex min-h-11 items-center transition-colors hover:text-ink">
            {{ __('app.about.privacy') }}
        </a>
        <a href="{{ config('app.repository_url') }}"
            class="inline-flex min-h-11 items-center gap-2 transition-colors hover:text-ink">
            <x-icons.github />
            {{ __('app.about.contribute_on_github') }}
        </a>
    </div>
</footer>
