@props([
    'id',
    'label',
    'ids',
    'open' => false,
    'help' => null,
    'selectAll' => false,
])

{{-- A part of a picker that can be closed. Searching opens every section with a match. --}}
<div x-data="{ open: @js($open), ids: @js($ids) }" x-show="hasMatch(ids)" role="group" aria-labelledby="{{ $id }}-heading">
    <div class="sticky top-0 z-10 flex bg-ground">
        <h3 id="{{ $id }}-heading" class="min-w-0 flex-1">
            <button type="button" @click="open = !open" :disabled="isSearching" aria-controls="{{ $id }}"
                :aria-expanded="open || isSearching ? 'true' : 'false'"
                class="group/heading flex min-h-11 w-full items-center gap-2.5 px-4 text-left text-[15px] -outline-offset-2 transition-colors enabled:hover:bg-raised">
                <x-icons.chevron
                    class="text-muted transition-transform group-aria-expanded/heading:rotate-90 group-disabled/heading:invisible" />
                <span class="font-medium">{{ $label }}</span>
                <span x-show="!isSearching" class="text-muted tabular-nums">{{ count($ids) }}</span>
                <span x-show="countSelected(ids) > 0" x-cloak @if ($selectAll) :class="(open || isSearching) && 'max-sm:hidden'" @endif class="ml-auto text-bright tabular-nums">
                    <span x-text="countSelected(ids)"></span> {{ __('app.teacher.agents.form.chosen') }}
                </span>
            </button>
        </h3>
        @if ($selectAll)
            <button type="button" x-show="open || isSearching" @if (!$open) x-cloak @endif @click="toggleMatches(ids)"
                aria-describedby="{{ $id }}-heading"
                class="min-h-11 shrink-0 px-4 text-[15px] text-muted -outline-offset-2 transition-colors hover:bg-raised hover:text-ink">
                <span x-show="!hasAllMatches(ids)">{{ __('app.teacher.agents.form.select_all') }}</span>
                <span x-show="hasAllMatches(ids)" x-cloak>{{ __('app.teacher.agents.form.select_none') }}</span>
            </button>
        @endif
    </div>

    <div id="{{ $id }}" x-show="open || isSearching" @if (!$open) x-cloak @endif class="pb-2">
        @if ($help)
            <p class="max-w-2xl px-4 pb-2 pl-10 text-sm text-pretty text-muted">{{ $help }}</p>
        @endif

        {{ $slot }}
    </div>
</div>
