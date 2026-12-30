{{-- Says who made this app and invites everyone to help build it. Takes the place of the site footer on the start page. --}}
<footer
    {{ $attributes->merge(['class' => 'group/contribute flex flex-col justify-between gap-x-12 gap-y-4 border-t border-line px-5 py-6 text-[15px] text-muted md:px-10 lg:flex-row lg:items-center']) }}>
    <div class="max-w-xl">
        <h2 class="font-medium text-ink">{{ __('app.about.made_by') }}</h2>
        <p class="mt-1 text-pretty">{{ __('app.about.invitation') }}</p>
    </div>

    <div class="flex shrink-0 flex-wrap items-center gap-x-6 gap-y-2">
        <x-pull-request-mark class="mr-2 w-36 max-xl:hidden" />
        <x-button :href="config('app.repository_url')" variant="secondary">
            <x-icons.github />
            {{ __('app.about.contribute_on_github') }}
        </x-button>
        <a href="{{ config('app.repository_url') }}/issues"
            class="inline-flex min-h-11 items-center transition-colors hover:text-ink">
            {{ __('app.about.report_issue') }}
        </a>
        <a href="{{ route('privacy') }}" class="inline-flex min-h-11 items-center transition-colors hover:text-ink">
            {{ __('app.about.privacy') }}
        </a>
    </div>
</footer>
