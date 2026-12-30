@props([
    'name',
    'models',
    'selected' => [],
    'defaultModel',
])

@php
    $groups = collect($models)->groupBy('group');

    // Shown on both the list and the chosen models.
    $details = collect($models)->mapWithKeys(fn(array $model) => [
        $model['id'] => [
            'price' => $model['overall_per_million'] === null ? null : '$' . number_format($model['overall_per_million'], 2),
            'cost' => $model['relative_cost'] === null ? null : round($model['relative_cost'], $model['relative_cost'] < 10 ? 1 : 0) . '×',
        ],
    ]);
@endphp

{{-- Expects models as listed by AgentConfigController. --}}
<x-picker :$name :ids="$details->keys()" x-data="modelPicker({{ Js::from($selected) }})" :search-label="__('app.teacher.agents.form.search_models')"
    :empty-label="__('app.teacher.agents.form.no_models_match')" :result-heading="__('app.teacher.agents.form.models_result')" {{ $attributes }}>
    @foreach ($groups as $group => $groupModels)
        <x-picker.section id="models-{{ $group }}" :label="__('app.teacher.agents.form.model_groups.' . $group)" :ids="$groupModels->pluck('id')" :open="$loop->first"
            :help="Lang::has('app.teacher.agents.form.model_groups_help.' . $group) ? __('app.teacher.agents.form.model_groups_help.' . $group) : null">
            @foreach ($groupModels->pluck('id') as $id)
                <x-picker.option :$id>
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
                </x-picker.option>
            @endforeach
        </x-picker.section>
    @endforeach

    <x-slot:summary>
        <span x-show="selected.length === 0">{{ __('app.teacher.agents.form.models_result_none', ['model' => $defaultModel]) }}</span>
        <span x-show="selected.length === 1" x-cloak>{{ __('app.teacher.agents.form.models_result_one') }}</span>
        <span x-show="selected.length > 1" x-cloak>{{ __('app.teacher.agents.form.models_result_many') }}</span>
    </x-slot:summary>

    <x-slot:result>
        <ul x-data="{ details: @js($details) }" x-show="selected.length > 0" x-cloak class="mt-3 divide-y divide-line border-t border-line">
            <template x-for="model in selected" :key="model">
                <li class="flex items-center gap-3">
                    <label class="flex min-h-11 min-w-0 flex-1 items-center gap-3 py-2" :class="selected.length > 1 && 'cursor-pointer'">
                        {{-- Not saved itself: it decides which model comes first in the hidden inputs of the picker. --}}
                        <input type="radio" name="{{ $name }}_start" :value="model" :checked="model === start" @change="preferredStart = model"
                            x-show="selected.length > 1" class="size-[18px] shrink-0 accent-bright">
                        <span class="flex min-w-0 flex-1 flex-wrap items-baseline gap-x-2.5">
                            <span x-text="model" class="wrap-anywhere"></span>
                            <span x-show="selected.length > 1 && model === start" class="text-sm text-bright">{{ __('app.teacher.agents.form.starting_model') }}</span>
                            <span x-show="!details[model]" class="text-sm text-danger">{{ __('app.teacher.agents.form.model_not_listed') }}</span>
                        </span>
                        <span x-text="details[model]?.cost" class="shrink-0 text-right tabular-nums"></span>
                    </label>
                    <button type="button" @click="remove(model)" :aria-label="@js(__('app.teacher.agents.form.remove_item')).replace(':item', model)"
                        class="-mr-3 grid size-11 shrink-0 place-items-center rounded-md text-muted transition-colors hover:bg-raised hover:text-ink">
                        <x-icons.close />
                    </button>
                </li>
            </template>
        </ul>
    </x-slot:result>
</x-picker>
