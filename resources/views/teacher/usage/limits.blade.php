@extends('layouts.app')

@section('title', __('app.teacher.usage.limits.title') . ' - ' . config('app.name', 'CurioGPT'))

@php
    $perPeriod = __('app.teacher.usage.limits.per_period.' . $period);
    $resetsAtLabel = $resetsAt->isoFormat('dddd D MMMM, LT');
@endphp

@section('content')
    <x-page :heading="__('app.teacher.usage.limits.title')" :back="route('teacher.usage.index')" :back-label="__('app.teacher.usage.limits.back')">
        <div class="grid items-start gap-5">
            <x-usage.panel :heading="__('app.teacher.usage.limits.model_limits')"
                :help="$defaultLimit === null
                    ? __('app.teacher.usage.limits.model_limits_help_unlimited', ['period' => $perPeriod])
                    : __('app.teacher.usage.limits.model_limits_help', ['period' => $perPeriod, 'default' => number_format($defaultLimit)])">
                @if ($models->isEmpty())
                    <p class="text-muted">{{ __('app.teacher.usage.limits.no_models') }}</p>
                @else
                    <form method="POST" action="{{ route('teacher.usage.limits.update') }}">
                        @csrf
                        @method('PUT')

                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[32rem] tabular-nums">
                                <thead class="text-sm text-muted">
                                    <tr class="border-b border-line">
                                        <th scope="col" class="py-2.5 pr-6 text-left font-normal">{{ __('app.common.model') }}</th>
                                        <th scope="col" class="py-2.5 pr-6 text-left font-normal">{{ __('app.teacher.usage.limits.tokens_per_period', ['period' => $perPeriod]) }}</th>
                                        <th scope="col" class="py-2.5 text-right font-normal">{{ __('app.teacher.usage.limits.max_cost') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach ($models as $index => $model)
                                        <tr>
                                            <th scope="row" class="py-2.5 pr-6 text-left font-medium">
                                                <label for="limit-{{ $index }}">{{ $model['model'] }}</label>
                                                <input type="hidden" name="limits[{{ $index }}][model]" value="{{ $model['model'] }}">
                                            </th>
                                            <td class="py-2.5 pr-6">
                                                <x-input type="number" inputmode="numeric" min="0" step="1000" class="max-w-44"
                                                    name="limits[{{ $index }}][tokens]" id="limit-{{ $index }}"
                                                    :aria-invalid="$errors->has('limits.' . $index . '.tokens') ? 'true' : null"
                                                    :value="old('limits.' . $index . '.tokens', $model['tokens'])"
                                                    :placeholder="$defaultLimit === null ? __('app.teacher.usage.limits.no_limit') : number_format($defaultLimit)" />
                                                <x-field-error name="limits.{{ $index }}.tokens" />
                                            </td>
                                            <td class="py-2.5 text-right text-muted">
                                                @if ($model['effective_tokens'] === null)
                                                    {{ __('app.teacher.usage.limits.no_limit') }}
                                                @elseif ($model['max_cost_usd'] === null)
                                                    {{ __('app.common.price_missing') }}
                                                @else
                                                    {{ __('app.teacher.usage.limits.max_cost_value', ['cost' => number_format($model['max_cost_usd'], 2), 'period' => $perPeriod]) }}
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-5">
                            <x-button type="submit">{{ __('app.teacher.usage.limits.save') }}</x-button>
                        </div>
                    </form>
                @endif
            </x-usage.panel>

            <x-usage.panel :heading="__('app.teacher.usage.limits.students')"
                :help="__('app.teacher.usage.limits.students_help', ['when' => $resetsAtLabel])">
                @if ($students->isEmpty())
                    <p class="text-muted">{{ __('app.teacher.usage.limits.no_students') }}</p>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($students as $student)
                            <li class="grid gap-x-8 gap-y-2 py-4 md:grid-cols-[minmax(0,14rem)_minmax(0,1fr)]">
                                <p class="font-medium wrap-anywhere md:pt-2">{{ $student['name'] }}</p>
                                <ul class="flex flex-col gap-1">
                                    @foreach ($student['allowances'] as $allowance)
                                        @php
                                            $grantId = 'grant-' . $loop->parent->index . '-' . $loop->index;
                                            // Suggests one more time the model's limit, as that is what the student ran out of.
                                            $suggestedGrant = max(1000, $allowance['limit'] === null ? 0 : $allowance['limit'] - $allowance['granted']);
                                        @endphp
                                        <li x-data="{ granting: false }" class="flex flex-col gap-2">
                                            <div class="flex flex-wrap items-center gap-x-5 gap-y-1">
                                                <span class="w-36 truncate">{{ $allowance['model'] }}</span>
                                                @if ($allowance['limit'] === null)
                                                    <span class="flex-1 text-[15px] text-muted tabular-nums">
                                                        {{ __('app.teacher.usage.limits.used_unlimited', ['used' => number_format($allowance['used'])]) }}
                                                    </span>
                                                @else
                                                    <x-usage.meter class="w-28" :percentage="$allowance['percentage']" :exhausted="$allowance['is_exhausted']"
                                                        :label="__('app.teacher.usage.limits.meter_label', ['student' => $student['name'], 'model' => $allowance['model']])" />
                                                    <span @class(['min-w-0 flex-1 text-[15px] tabular-nums', 'text-danger' => $allowance['is_exhausted'], 'text-muted' => !$allowance['is_exhausted']])>
                                                        {{ __('app.teacher.usage.limits.used_of', ['used' => number_format($allowance['used']), 'limit' => number_format($allowance['limit'])]) }}
                                                        @if ($allowance['granted'] > 0)
                                                            ({{ __('app.teacher.usage.limits.includes_granted', ['granted' => number_format($allowance['granted'])]) }})
                                                        @endif
                                                        @if ($allowance['is_exhausted'])
                                                            <span class="font-medium whitespace-nowrap">· {{ __('app.teacher.usage.limits.limit_reached') }}</span>
                                                        @endif
                                                    </span>
                                                    <x-button variant="quiet" @click="granting = !granting" ::aria-expanded="granting ? 'true' : 'false'" aria-controls="{{ $grantId }}">
                                                        {{ __('app.teacher.usage.limits.grant_more') }}
                                                    </x-button>
                                                @endif
                                            </div>

                                            @if ($allowance['limit'] !== null)
                                                <form id="{{ $grantId }}" x-show="granting" x-cloak method="POST" action="{{ route('teacher.usage.grants.store') }}"
                                                    class="mb-3 flex flex-wrap items-end gap-3 rounded-md bg-raised p-4">
                                                    @csrf
                                                    <input type="hidden" name="user_id" value="{{ $student['id'] }}">
                                                    <input type="hidden" name="model" value="{{ $allowance['model'] }}">
                                                    <div class="flex flex-col gap-1.5 text-[15px]">
                                                        <label for="{{ $grantId }}-tokens">{{ __('app.teacher.usage.limits.grant_tokens') }}</label>
                                                        <x-input type="number" name="tokens" :id="$grantId . '-tokens'" inputmode="numeric" min="1" step="1000" required
                                                            class="w-40" :value="$suggestedGrant" />
                                                    </div>
                                                    <div class="flex min-w-48 flex-1 flex-col gap-1.5 text-[15px]">
                                                        <label for="{{ $grantId }}-reason">{{ __('app.teacher.usage.limits.grant_reason') }}</label>
                                                        <x-input name="reason" :id="$grantId . '-reason'" maxlength="200" />
                                                    </div>
                                                    <x-button type="submit">{{ __('app.teacher.usage.limits.grant_submit') }}</x-button>
                                                    <p class="w-full text-sm text-muted">{{ __('app.teacher.usage.limits.grant_help', ['when' => $resetsAtLabel]) }}</p>
                                                </form>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-usage.panel>

            <x-usage.panel :heading="__('app.teacher.usage.limits.grants')"
                :help="__('app.teacher.usage.limits.grants_help', ['when' => $resetsAtLabel])">
                @if ($grants->isEmpty())
                    <p class="text-muted">{{ __('app.teacher.usage.limits.no_grants') }}</p>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($grants as $grant)
                            <li class="flex flex-wrap items-center justify-between gap-x-6 gap-y-1 py-2">
                                <div class="min-w-0 flex-1">
                                    <p class="wrap-anywhere">
                                        <span class="font-medium">{{ $grant->user?->name ?? __('app.common.unknown_student') }}</span>
                                        <span class="tabular-nums">+{{ number_format($grant->tokens) }}</span>
                                        <span class="text-muted">{{ __('app.common.tokens') }}, {{ $grant->model }}</span>
                                    </p>
                                    <p class="text-[15px] text-muted wrap-anywhere">
                                        @if ($grant->grantedBy)
                                            {{ __('app.teacher.usage.limits.granted_by', ['teacher' => $grant->grantedBy->name]) }}@if ($grant->reason): @endif
                                        @endif
                                        {{ $grant->reason }}
                                    </p>
                                </div>
                                <form method="POST" action="{{ route('teacher.usage.grants.destroy', $grant) }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-button variant="danger" type="submit"
                                        onclick="return confirm({{ Js::from(__('app.teacher.usage.limits.revoke_confirm')) }})">
                                        {{ __('app.teacher.usage.limits.revoke') }}
                                    </x-button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-usage.panel>
        </div>
    </x-page>
@endsection
