@props([
    'name',
    'items',
    'selected' => [],
    'searchLabel',
    'emptyLabel',
])

{{-- Expects items shaped as ['id' => ..., 'label' => ..., 'hint' => ...?]. Behaviour lives in app.js. --}}
<div x-data="checklist(@js($items), @js($selected))" {{ $attributes }}>
    <template x-for="id in selected" :key="id">
        <input type="hidden" name="{{ $name }}[]" :value="id">
    </template>
    {{-- Without this, unticking every item would leave the field out of the request and keep the saved items. --}}
    <template x-if="selected.length === 0">
        <input type="hidden" name="{{ $name }}" value="">
    </template>

    <div class="flex flex-wrap items-center gap-2">
        <x-input type="search" x-model="search" :placeholder="$searchLabel" :aria-label="$searchLabel"
            @keydown.enter.prevent="" class="min-w-40 flex-1" />
        <x-button variant="quiet" @click="selectAll()">{{ __('app.teacher.agents.form.select_all') }}</x-button>
        <x-button variant="quiet" @click="selectNone()">{{ __('app.teacher.agents.form.select_none') }}</x-button>
    </div>

    <div class="mt-3 max-h-72 overflow-y-auto rounded-md border border-line p-1">
        <template x-for="item in filtered" :key="item.id">
            <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded px-3 transition-colors hover:bg-raised">
                <input type="checkbox" :checked="selected.includes(item.id)" @change="toggle(item.id)"
                    class="size-[18px] shrink-0 accent-bright">
                <span x-text="item.label" class="min-w-0 truncate"></span>
                <span x-text="item.hint" x-show="item.hint" class="ml-auto shrink-0 text-sm text-muted"></span>
            </label>
        </template>
        <p x-show="filtered.length === 0" x-cloak class="px-3 py-6 text-center text-muted">{{ $emptyLabel }}</p>
    </div>
</div>
