@props([
    'name',
    'ids',
    'searchLabel',
    'emptyLabel',
    'resultHeading',
])

{{-- Expects x-data with a picker from picker.js, and x-picker.section components as content. --}}
<div {{ $attributes->merge(['class' => 'overflow-hidden rounded-md border border-line']) }}>
    <template x-for="id in ordered" :key="id">
        <input type="hidden" name="{{ $name }}[]" :value="id">
    </template>
    {{-- Without this, removing everything would leave the field out of the request and keep what was saved. --}}
    <template x-if="selected.length === 0">
        <input type="hidden" name="{{ $name }}" value="">
    </template>

    <div class="border-b border-line p-3">
        <x-input type="search" x-model="search" :placeholder="$searchLabel" :aria-label="$searchLabel" @keydown.enter.prevent="" />
    </div>

    {{-- This height cuts a row in half, which shows that there is more to scroll to. --}}
    <div class="max-h-106 divide-y divide-line overflow-y-auto">
        {{ $slot }}

        <p x-show="!hasMatch(@js($ids))" x-cloak role="status" class="px-4 py-8 text-center text-muted">{{ $emptyLabel }}</p>
    </div>

    <div class="border-t border-line bg-surface p-4">
        <div class="flex min-h-11 items-start justify-between gap-x-4">
            <div class="min-w-0 flex-1" aria-live="polite">
                <h3 class="font-medium">{{ $resultHeading }}</h3>
                <p class="text-[15px] text-pretty text-muted">{{ $summary }}</p>
            </div>
            <x-button variant="quiet" x-show="selected.length > 1" x-cloak @click="selected = []" class="-mt-2.5 -mr-3 shrink-0 text-[15px]">
                {{ __('app.teacher.agents.form.clear_selection') }}
            </x-button>
        </div>

        {{ $result }}
    </div>
</div>
