@php
    $agent ??= null;
    $models ??= [];

    $tabs = [
        'general' => ['name', 'description', 'image', 'instructions'],
        'access' => ['is_enabled', 'available_from', 'available_until', 'history_is_disabled', 'turn_limit', 'allowed_groups'],
        'advanced' => ['allowed_models'],
        'monitoring' => ['monitoring_is_enabled', 'monitoring_instructions', 'monitoring_model'],
    ];

    if ($agent) {
        $tabs['attachments'] = ['attachment'];
    }

    $requestedTab = request()->query('tab');

    // Open on the tab that needs attention, so that a validation message is never hidden.
    $activeTab = collect($tabs)->search(fn(array $fields) => $errors->hasAny($fields))
        ?: (in_array($requestedTab, array_keys($tabs), true) ? $requestedTab : 'general');

    $availableFrom = substr((string) old('available_from', $agent?->available_from), 0, 5);
    $availableUntil = substr((string) old('available_until', $agent?->available_until), 0, 5);
@endphp

<div x-data="urlTabs(@js($activeTab))">
    <div role="tablist" aria-label="{{ __('app.teacher.agents.form.sections') }}"
        class="mb-6 -ml-3.5 flex flex-wrap gap-1" @keydown.right.prevent="$focus.wrap().next()"
        @keydown.left.prevent="$focus.wrap().previous()">
        @foreach (array_keys($tabs) as $tab)
            <button type="button" role="tab" id="tab-{{ $tab }}" aria-controls="panel-{{ $tab }}"
                @click="tab = @js($tab)" @focus="tab = @js($tab)"
                :aria-selected="tab === @js($tab) ? 'true' : 'false'"
                class="min-h-11 rounded-md px-3.5 text-muted transition-colors hover:bg-raised aria-selected:bg-raised aria-selected:text-ink">
                {{ __("app.teacher.agents.form.tabs.{$tab}") }}
            </button>
        @endforeach
    </div>

    <x-tab-panel name="general" :active="$activeTab" class="flex flex-col gap-5.5 border-t border-line py-6">
        <x-field name="name" :label="__('app.teacher.agents.form.name')">
            <x-input name="name" :value="old('name', $agent?->name)" required maxlength="100"
                :placeholder="__('app.teacher.agents.form.name_placeholder')" />
        </x-field>

        <x-field name="description" :label="__('app.teacher.agents.form.short_description')">
            <x-input name="description" :value="old('description', $agent?->description)" maxlength="300"
                :placeholder="__('app.teacher.agents.form.short_description_placeholder')" />
        </x-field>

        <x-field name="image" :label="__('app.teacher.agents.form.image')" :help="$agent?->image_path ? __('app.teacher.agents.form.upload_new_image') : null">
            @if ($agent?->image_url)
                <img src="{{ $agent->image_url }}" alt="{{ $agent->name }}" class="mb-3 size-20 rounded-md object-cover">
            @endif
            <x-file-input name="image" accept="image/*" />
        </x-field>

        <x-field name="instructions" :label="__('app.teacher.agents.form.instructions')">
            <x-textarea name="instructions" rows="10" required maxlength="50000" :placeholder="__('app.teacher.agents.form.instructions_placeholder')">{{ old('instructions', $agent?->instructions) }}</x-textarea>
        </x-field>
    </x-tab-panel>

    <x-tab-panel name="access" :active="$activeTab">
        <x-form-section :heading="__('app.teacher.agents.form.availability')" x-data="{
            enabled: {{ Js::from((bool) old('is_enabled', $agent?->is_enabled ?? true)) }},
            hasTimeWindow: {{ Js::from($availableFrom !== '' || $availableUntil !== '') }},
            availableFrom: {{ Js::from($availableFrom) }},
            availableUntil: {{ Js::from($availableUntil) }},
        }" x-init="$watch('hasTimeWindow', (isRestricted) => { if (!isRestricted) { availableFrom = availableUntil = ''; } })">
            <input type="hidden" name="is_enabled" :value="enabled ? '1' : '0'">
            <x-toggle model="enabled" :on-label="__('app.teacher.agents.form.enabled')" :off-label="__('app.teacher.agents.form.disabled')" />

            <div x-show="enabled" class="flex flex-col gap-3">
                <x-toggle model="hasTimeWindow" :on-label="__('app.teacher.agents.form.restricted_time_window')" :off-label="__('app.teacher.agents.form.not_restricted_time_window')" />

                <div x-show="hasTimeWindow" class="flex flex-wrap items-start gap-4">
                    <x-field name="available_from" :label="__('app.teacher.agents.form.from')">
                        <x-input type="time" name="available_from" x-model="availableFrom" />
                    </x-field>
                    <x-field name="available_until" :label="__('app.teacher.agents.form.until')">
                        <x-input type="time" name="available_until" x-model="availableUntil" />
                    </x-field>
                    <p class="basis-full text-[15px] text-muted">
                        {{ __('app.teacher.agents.form.current_server_time') }} {{ now()->format('H:i') }}
                    </p>
                </div>
            </div>
        </x-form-section>

        <x-form-section :heading="__('app.teacher.agents.form.conversation_history')" :help="__('app.teacher.agents.form.conversation_history_help')" x-data="{ historyEnabled: {{ Js::from(!old('history_is_disabled', $agent?->history_is_disabled ?? false)) }} }">
            <input type="hidden" name="history_is_disabled" :value="historyEnabled ? '0' : '1'">
            <x-toggle model="historyEnabled" :on-label="__('app.teacher.agents.form.history_enabled')" :off-label="__('app.teacher.agents.form.history_disabled')" />
        </x-form-section>

        <x-form-section :heading="__('app.teacher.agents.form.turn_limit')" :help="__('app.teacher.agents.form.turn_limit_help')">
            <x-input type="number" name="turn_limit" min="1" max="1000" required :value="old('turn_limit', $agent?->turn_limit ?? 25)"
                :aria-label="__('app.teacher.agents.form.turn_limit')" class="max-w-32" />
            <x-field-error name="turn_limit" />
        </x-form-section>

        <x-form-section :heading="__('app.teacher.agents.form.groups_heading')" :help="__('app.teacher.agents.form.groups_help')">
            @if (empty($groups))
                <p class="text-muted">{{ __('app.teacher.agents.form.no_groups_available') }}</p>
            @else
                <x-checklist name="allowed_groups" :items="collect($groups)->map(fn($group) => ['id' => $group['id'], 'label' => $group['name']])->values()" :selected="array_map('intval', old('allowed_groups', $agent?->allowed_groups) ?? [])"
                    :search-label="__('app.teacher.agents.form.search_groups')" :empty-label="__('app.teacher.agents.form.no_groups_match')" />
            @endif
            <x-field-error name="allowed_groups" />
        </x-form-section>
    </x-tab-panel>

    <x-tab-panel name="advanced" :active="$activeTab">
        <x-form-section :heading="__('app.teacher.agents.form.student_selectable_models')" :help="__('app.teacher.agents.form.student_selectable_models_help')">
            <x-model-picker name="allowed_models" :$models :selected="array_values(old('allowed_models', $agent?->allowed_models) ?? [])"
                :default-model="\App\Models\AgentConfig::DEFAULT_MODEL" />
            <x-field-error name="allowed_models" />
        </x-form-section>
    </x-tab-panel>

    <x-tab-panel name="monitoring" :active="$activeTab">
        <x-form-section :heading="__('app.teacher.agents.form.tabs.monitoring')" :help="__('app.teacher.agents.form.monitoring_help')" x-data="{ monitoringEnabled: {{ Js::from((bool) old('monitoring_is_enabled', $agent?->monitoring_is_enabled ?? false)) }} }">
            <input type="hidden" name="monitoring_is_enabled" :value="monitoringEnabled ? '1' : '0'">
            <x-toggle model="monitoringEnabled" :on-label="__('app.teacher.agents.form.monitoring_enabled')" :off-label="__('app.teacher.agents.form.monitoring_disabled')" />

            <div x-show="monitoringEnabled" class="flex flex-col gap-5.5 pt-2">
                <x-field name="monitoring_instructions" :label="__('app.teacher.agents.form.monitoring_instructions')">
                    <x-textarea name="monitoring_instructions" rows="6" maxlength="50000" :placeholder="__('app.teacher.agents.form.monitoring_instructions_placeholder')">{{ old('monitoring_instructions', $agent?->monitoring_instructions) }}</x-textarea>
                </x-field>

                <x-field name="monitoring_model" :label="__('app.teacher.agents.form.monitoring_model')">
                    <x-select name="monitoring_model">
                        <option value="">{{ __('app.teacher.agents.form.use_system_default') }}</option>
                        @foreach (collect($models)->groupBy('group') as $group => $groupModels)
                            <optgroup label="{{ __("app.teacher.agents.form.model_groups.{$group}") }}">
                                @foreach ($groupModels as $model)
                                    <option value="{{ $model['id'] }}" @selected(old('monitoring_model', $agent?->monitoring_model) === $model['id'])>
                                        {{ $model['id'] }} {{ $model['display'] }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </x-select>
                </x-field>
            </div>
        </x-form-section>
    </x-tab-panel>

    @if ($agent)
        <x-tab-panel name="attachments" :active="$activeTab">
            <x-form-section :heading="__('app.teacher.agents.form.teacher_attachments')" :help="__('app.teacher.agents.form.attachments_help')">
                <div class="flex flex-wrap items-center gap-3">
                    <x-file-input name="attachment" form="agent-attachments-upload" required class="flex-1 basis-60"
                        :aria-label="__('app.teacher.agents.form.teacher_attachments')" />
                    <x-button variant="secondary" type="submit" form="agent-attachments-upload">
                        {{ __('app.common.upload') }}
                    </x-button>
                </div>
                <x-field-error name="attachment" />

                @if (empty($agent->attachments))
                    <p class="text-muted">{{ __('app.teacher.agents.form.no_attachments_yet') }}</p>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($agent->attachments as $attachment)
                            @php
                                $details = array_filter([
                                    $attachment['mime'] ?? 'application/octet-stream',
                                    empty($attachment['size']) ? null : number_format($attachment['size'] / 1024, 1) . ' KB',
                                    empty($attachment['uploaded_at']) ? null : \Illuminate\Support\Carbon::parse($attachment['uploaded_at'])->diffForHumans(),
                                ]);
                            @endphp
                            <li class="flex flex-wrap items-center justify-between gap-x-4 py-3">
                                <div class="min-w-0 flex-1 basis-60">
                                    <p class="truncate">{{ $attachment['name'] ?? basename($attachment['storage_path'] ?? '') }}</p>
                                    <p class="truncate text-sm text-muted">{{ implode(', ', $details) }}</p>
                                </div>
                                <div class="-mx-3 flex text-[15px]">
                                    <x-button variant="quiet" :href="route('teacher.agents.attachments.download', [$agent, $attachment['id'] ?? ''])">
                                        {{ __('app.common.download') }}
                                    </x-button>
                                    <x-button variant="danger" type="submit" form="agent-attachment-delete-{{ $attachment['id'] ?? '' }}"
                                        onclick="return confirm({{ Js::from(__('app.teacher.agents.form.delete_attachment_confirm')) }})">
                                        {{ __('app.common.delete') }}
                                    </x-button>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-form-section>
        </x-tab-panel>
    @endif
</div>
