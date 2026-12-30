@props([
    'name',
    'groups',
    'selected' => [],
])

@php
    $groups = collect($groups);
    $ids = $groups->pluck('id');
    $searchTexts = $groups->mapWithKeys(fn(array $group) => [$group['id'] => trim("{$group['name']} {$group['years']}")]);

    // The chosen groups follow the order of the list. Groups that no longer exist come last.
    $selected = $ids->intersect($selected)->merge(collect($selected)->diff($ids))->values();
@endphp

{{-- Expects groups as listed by AgentConfigController. The ids become object keys, so an empty or numbered list must not turn into an array. --}}
<x-picker :$name :$ids x-data="picker({{ Js::from($selected) }}, {{ Js::from((object) $searchTexts->all()) }})" :search-label="__('app.teacher.agents.form.search_groups')"
    :empty-label="__('app.teacher.agents.form.no_groups_match')" :result-heading="__('app.teacher.agents.form.groups_result')" {{ $attributes }}>
    @foreach ($groups->groupBy('section') as $section => $sectionGroups)
        <x-picker.section id="groups-{{ $section }}" :label="__('app.teacher.agents.form.group_sections.' . $section)" :ids="$sectionGroups->pluck('id')" :open="$loop->first" select-all>
            @foreach ($sectionGroups as $group)
                <x-picker.option :id="$group['id']">
                    <span class="min-w-0 flex-1 wrap-anywhere">{{ $group['name'] }}</span>
                    <span class="shrink-0 text-sm text-muted tabular-nums">{{ $group['years'] }}</span>
                </x-picker.option>
            @endforeach
        </x-picker.section>
    @endforeach

    <x-slot:summary>
        <span x-show="selected.length === 0">{{ __('app.teacher.agents.form.groups_result_none') }}</span>
        <span x-show="selected.length > 0" x-cloak>{{ __('app.teacher.agents.form.groups_result_some') }}</span>
    </x-slot:summary>

    <x-slot:result>
        <ul x-data="{ groups: @js((object) $groups->keyBy('id')->all()) }" x-show="selected.length > 0" x-cloak class="mt-3 flex flex-wrap gap-2">
            <template x-for="id in selected" :key="id">
                <li x-data="{ get label() { return groups[id]?.name ?? `#${id}` } }" class="max-w-full">
                    <button type="button" @click="remove(id)" :aria-label="@js(__('app.teacher.agents.form.remove_item')).replace(':item', label)"
                        class="group/chip flex min-h-9 items-center gap-2 rounded-md bg-raised px-3 py-1 text-left text-[15px]">
                        <span x-text="label" class="min-w-0 wrap-anywhere"></span>
                        {{-- Classes of another school year stand out, as they often have the same name as a current one. --}}
                        <span x-show="['upcoming', 'past'].includes(groups[id]?.section)" x-text="groups[id]?.years"
                            class="shrink-0 text-sm text-muted tabular-nums"></span>
                        <span x-show="!groups[id]" class="text-sm text-danger">{{ __('app.teacher.agents.form.group_not_listed') }}</span>
                        <x-icons.close class="text-muted transition-colors group-hover/chip:text-ink" />
                    </button>
                </li>
            </template>
        </ul>
    </x-slot:result>
</x-picker>
