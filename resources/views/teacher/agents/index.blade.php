@extends('layouts.app')

@section('title', __('app.teacher.agents.manage_title') . ' - ' . config('app.name', 'CurioGPT'))

@section('content')
    <x-page :heading="__('app.teacher.agents.agents')">
        <x-slot:actions>
            <x-button :href="route('teacher.agents.create')">{{ __('app.teacher.agents.new_agent') }}</x-button>
        </x-slot:actions>

        @if ($agents->isEmpty())
            <x-empty>{{ __('app.teacher.agents.no_agents_yet') }}</x-empty>
        @else
            <ul class="divide-y divide-line border-t border-line">
                @foreach ($agents as $agent)
                    <li class="flex flex-wrap items-start justify-between gap-x-8 gap-y-2 py-5">
                        <div class="flex min-w-0 flex-1 basis-80 items-start gap-4">
                            @if ($agent->image_url)
                                <img src="{{ $agent->image_url }}" alt="" class="size-10 shrink-0 rounded-md object-cover">
                            @else
                                <span aria-hidden="true"
                                    class="grid size-10 shrink-0 place-items-center rounded-md bg-raised font-medium text-muted">{{ Str::upper(Str::substr($agent->name, 0, 1)) }}</span>
                            @endif

                            <div class="min-w-0">
                                <h2 class="font-medium wrap-anywhere">
                                    <a href="{{ route('teacher.agents.edit', $agent) }}"
                                        class="underline-offset-4 hover:underline">{{ $agent->name }}</a>
                                </h2>
                                @if ($agent->description)
                                    <p class="text-[15px] text-muted wrap-anywhere">{{ $agent->description }}</p>
                                @endif
                                <p class="mt-1.5 flex flex-wrap items-center gap-x-2 text-[15px]">
                                    <span @class([
                                        'size-2 rounded-full',
                                        'bg-bright' => $agent->is_enabled,
                                        'border border-muted' => !$agent->is_enabled,
                                    ])></span>
                                    @if (!$agent->is_enabled)
                                        <span class="text-muted">{{ __('app.common.disabled') }}</span>
                                    @elseif ($agent->available_from || $agent->available_until)
                                        <span class="tabular-nums">
                                            {{ substr($agent->available_from ?? '??:??', 0, 5) }} –
                                            {{ substr($agent->available_until ?? '??:??', 0, 5) }}
                                        </span>
                                    @else
                                        <span>{{ __('app.teacher.agents.always_available') }}</span>
                                    @endif
                                </p>
                                @if (!empty($agent->allowed_groups))
                                    <p class="text-[15px] text-muted">
                                        {{ collect($agent->allowed_groups)->map(fn($id) => data_get($groups->get($id), 'name', '#' . $id))->implode(', ') }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        <div class="-mx-3 flex flex-wrap items-center text-[15px]">
                            <x-button variant="quiet" :href="route('teacher.agents.edit', $agent)">
                                {{ __('app.common.edit') }}<span class="sr-only"> {{ $agent->name }}</span>
                            </x-button>
                            <form method="POST" action="{{ route('teacher.agents.revokeHistory', $agent) }}"
                                onsubmit="return confirm(@js(__('app.teacher.agents.revoke_history_confirm')))">
                                @csrf
                                <x-button variant="danger" type="submit">
                                    {{ __('app.teacher.agents.revoke_history') }}<span class="sr-only"> {{ $agent->name }}</span>
                                </x-button>
                            </form>
                            <form method="POST" action="{{ route('teacher.agents.destroy', $agent) }}"
                                onsubmit="return confirm(@js(__('app.teacher.agents.delete_confirm')))">
                                @csrf
                                @method('DELETE')
                                <x-button variant="danger" type="submit">
                                    {{ __('app.common.delete') }}<span class="sr-only"> {{ $agent->name }}</span>
                                </x-button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-page>
@endsection
