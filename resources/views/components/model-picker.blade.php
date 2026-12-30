@props([
    'name',
    'models',
    'selected' => [],
    'defaultModel',
])

@php
    $groups = collect($models)->groupBy('group');
    $openGroup = $groups->keys()->first();

    // Shown on both the list and the chosen models.
    $details = collect($models)->mapWithKeys(fn(array $model) => [
        $model['id'] => [
            'price' => $model['overall_per_million'] === null ? null : '$' . number_format($model['overall_per_million'], 2),
            'cost' => $model['relative_cost'] === null ? null : round($model['relative_cost'], $model['relative_cost'] < 10 ? 1 : 0) . '×',
        ],
    ]);
@endphp

{{-- Expects models as listed by AgentConfigController. Behaviour lives in model-picker.js. --}}
<div x-data="modelPicker(@js($selected))" {{ $attributes->merge(['class' => 'overflow-hidden rounded-md border border-line']) }}>
    <template x-for="model in ordered" :key="model">
        <input type="hidden" name="{{ $name }}[]" :value="model">
    </template>
    {{-- Without this, removing every model would leave the field out of the request and keep the saved models. --}}
    <template x-if="selected.length === 0">
        <input type="hidden" name="{{ $name }}" value="">
    </template>

    <div class="border-b border-line p-3">
        <x-input type="search" x-model="search" :placeholder="__('app.teacher.agents.form.search_models')" :aria-label="__('app.teacher.agents.form.search_models')"
            @keydown.enter.prevent="" />
    </div>

    <div class="max-h-112 divide-y divide-line overflow-y-auto">
        @foreach ($groups as $group => $groupModels)
            @php($ids = $groupModels->pluck('id'))
            <div x-data="{ open: @js($group === $openGroup), ids: @js($ids) }" x-show="hasMatch(ids)" role="group"
                aria-labelledby="models-{{ $group }}-heading">
                <h3 id="models-{{ $group }}-heading" class="sticky top-0 z-10 bg-ground">
                    <button type="button" @click="open = !open" :disabled="isSearching" aria-controls="models-{{ $group }}"
                        :aria-expanded="open || isSearching ? 'true' : 'false'"
                        class="group/heading flex min-h-11 w-full items-center gap-2.5 px-4 text-left text-[15px] -outline-offset-2 transition-colors enabled:hover:bg-raised">
                        <x-icons.chevron
                            class="text-muted transition-transform group-aria-expanded/heading:rotate-90 group-disabled/heading:invisible" />
                        <span class="font-medium">{{ __("app.teacher.agents.form.model_groups.{$group}") }}</span>
                        <span x-show="!isSearching" class="text-muted tabular-nums">{{ $ids->count() }}</span>
                        <span x-show="countSelected(ids) > 0" x-cloak class="ml-auto text-bright tabular-nums">
                            <span x-text="countSelected(ids)"></span> {{ __('app.teacher.agents.form.models_chosen') }}
                        </span>
                    </button>
                </h3>

                <div id="models-{{ $group }}" x-show="open || isSearching" @if ($group !== $openGroup) x-cloak @endif class="pb-2">
                    @if (Lang::has("app.teacher.agents.form.model_groups_help.{$group}"))
                        <p class="max-w-2xl px-4 pb-2 pl-10 text-sm text-pretty text-muted">
                            {{ __("app.teacher.agents.form.model_groups_help.{$group}") }}
                        </p>
                    @endif

                    @foreach ($ids as $id)
                        <label x-show="matches(@js($id))"
                            class="flex min-h-11 cursor-pointer items-center gap-3 py-2 pr-4 pl-10 transition-colors hover:bg-raised">
                            <input type="checkbox" value="{{ $id }}" x-model="selected" class="size-[18px] shrink-0 accent-bright">
                            <span class="flex min-w-0 flex-1 flex-wrap items-baseline gap-x-2.5">
                                <span class="wrap-anywhere">{{ $id }}</span>
                                @if ($id === $defaultModel)
                                    <span class="text-sm text-muted">{{ __('app.teacher.agents.form.system_default') }}</span>
                                @endif
                            </span>
                            @if ($details[$id]['price'])
                                <span class="w-14 shrink-0 text-right tabular-nums">{{ $details[$id]['cost'] }}</span>
                                <span class="w-16 shrink-0 text-right text-sm text-muted tabular-nums">{{ $details[$id]['price'] }}</span>
                            @endif
                        </label>
                    @endforeach
                </div>
            </div>
        @endforeach

        <p x-show="!hasMatch(@js($details->keys()))" x-cloak role="status" class="px-4 py-8 text-center text-muted">
            {{ __('app.teacher.agents.form.no_models_match') }}
        </p>
    </div>

    <div x-data="{ details: @js($details) }" class="border-t border-line bg-surface p-4">
        <div class="flex min-h-11 items-start justify-between gap-x-4">
            <div class="min-w-0 flex-1" aria-live="polite">
                <h3 class="font-medium">{{ __('app.teacher.agents.form.models_result') }}</h3>
                <p class="text-[15px] text-pretty text-muted">
                    <span x-show="selected.length === 0">{{ __('app.teacher.agents.form.models_result_none', ['model' => $defaultModel]) }}</span>
                    <span x-show="selected.length === 1" x-cloak>{{ __('app.teacher.agents.form.models_result_one') }}</span>
                    <span x-show="selected.length > 1" x-cloak>{{ __('app.teacher.agents.form.models_result_many') }}</span>
                </p>
            </div>
            <x-button variant="quiet" x-show="selected.length > 1" x-cloak @click="selected = []" class="-mt-2.5 -mr-3 shrink-0 text-[15px]">
                {{ __('app.teacher.agents.form.clear_models') }}
            </x-button>
        </div>

        <ul x-show="selected.length > 0" x-cloak class="mt-3 divide-y divide-line border-t border-line">
            <template x-for="model in selected" :key="model">
                <li class="flex items-center gap-3">
                    <label class="flex min-h-11 min-w-0 flex-1 items-center gap-3 py-2" :class="selected.length > 1 && 'cursor-pointer'">
                        {{-- Not saved itself: it decides which model comes first in the hidden inputs above. --}}
                        <input type="radio" name="{{ $name }}_start" :value="model" :checked="model === start" @change="preferredStart = model"
                            x-show="selected.length > 1" class="size-[18px] shrink-0 accent-bright">
                        <span class="flex min-w-0 flex-1 flex-wrap items-baseline gap-x-2.5">
                            <span x-text="model" class="wrap-anywhere"></span>
                            <span x-show="selected.length > 1 && model === start" class="text-sm text-bright">{{ __('app.teacher.agents.form.starting_model') }}</span>
                            <span x-show="!details[model]" class="text-sm text-danger">{{ __('app.teacher.agents.form.model_not_listed') }}</span>
                        </span>
                        <span x-text="details[model]?.cost" class="shrink-0 text-right tabular-nums"></span>
                    </label>
                    <button type="button" @click="remove(model)" :aria-label="@js(__('app.teacher.agents.form.remove_model')).replace(':model', model)"
                        class="-mr-3 grid size-11 shrink-0 place-items-center rounded-md text-muted transition-colors hover:bg-raised hover:text-ink">
                        <x-icons.close />
                    </button>
                </li>
            </template>
        </ul>
    </div>
</div>
