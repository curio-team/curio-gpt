@extends('layouts.app')

@section('title', $agentConfig->name . ' - ' . config('app.name', 'CurioGPT'))

@push('head')
    @vite(['resources/js/chat.js'])
@endpush

{{-- The chat brings its own sidebar, which takes the place of the site header and footer. --}}
@section('header', '')
@section('footer', '')

@section('content')
    <div class="flex h-dvh overflow-hidden" x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false">
        <div x-show="sidebarOpen" x-cloak x-transition.opacity @click="sidebarOpen = false"
            class="fixed inset-0 z-10 bg-black/60 lg:hidden"></div>

        <aside id="sidebar" aria-label="{{ __('app.chat.sidebar') }}"
            class="fixed inset-y-0 left-0 z-20 flex w-72 max-w-[85vw] shrink-0 flex-col gap-6 overflow-y-auto bg-surface px-3 py-4 transition-[translate,visibility] duration-200 max-lg:invisible max-lg:-translate-x-full lg:static lg:w-66"
            :class="{ 'max-lg:invisible max-lg:-translate-x-full': !sidebarOpen }">
            <div class="flex items-center justify-between pl-2.5">
                <x-logo />
                <button type="button" @click="sidebarOpen = false" aria-label="{{ __('app.common.close') }}"
                    class="grid size-11 place-items-center rounded-md text-muted hover:bg-raised hover:text-ink lg:hidden">
                    <x-icons.close class="size-5" />
                </button>
            </div>

            <nav aria-labelledby="sidebar-agents">
                <h2 id="sidebar-agents" class="mb-1 px-2.5 text-sm text-muted">{{ __('app.teacher.agents.agents') }}</h2>
                <ul class="flex flex-col gap-0.5">
                    @foreach ($agents as $agent)
                        <li>
                            <a href="{{ route('chat.show', $agent) }}"
                                @if ($agent->is($agentConfig)) aria-current="page" @endif
                                class="flex min-h-11 items-center rounded-md px-2.5 py-1.5 leading-snug wrap-anywhere transition-colors hover:bg-raised aria-[current=page]:bg-raised aria-[current=page]:font-medium">
                                {{ $agent->name }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <section aria-labelledby="sidebar-history" class="flex-1">
                <div class="flex items-center justify-between pl-2.5">
                    <h2 id="sidebar-history" class="text-sm text-muted">{{ __('app.common.history') }}</h2>
                    <button type="button" data-new-chat @click="sidebarOpen = false"
                        aria-label="{{ __('app.chat.start_new_chat') }}"
                        class="min-h-11 rounded-md px-2.5 text-[15px] text-bright transition-colors hover:bg-raised">
                        + {{ __('app.common.new') }}
                    </button>
                </div>
                @if ($agentConfig->history_is_disabled)
                    <p class="px-2.5 text-[15px] text-muted">{{ __('app.chat.history_disabled') }}</p>
                @else
                    <div id="conversations-list" class="flex flex-col gap-0.5" @click="sidebarOpen = false"></div>
                @endif
            </section>

            <div class="border-t border-line px-2.5 pt-3 text-[15px] text-muted">
                @if (auth()->user()->isTeacher())
                    <a href="{{ route('teacher.agents.index') }}"
                        class="flex min-h-11 items-center transition-colors hover:text-ink">{{ __('app.nav.for_teachers') }}</a>
                @endif
                <p class="truncate py-1">{{ auth()->user()->name }}</p>
            </div>

            <div class="border-t border-line px-2.5 pt-3 text-[13px] text-muted">
                <p class="text-pretty">{{ __('app.about.made_by') }}</p>
                {{-- These open in a new tab, because a chat without history is lost when leaving the page. --}}
                <a href="{{ route('privacy') }}" target="_blank" rel="noopener"
                    class="flex min-h-11 items-center transition-colors hover:text-ink">
                    {{ __('app.about.privacy') }}
                    <span class="sr-only">({{ __('app.common.opens_in_new_tab') }})</span>
                </a>
                <a href="{{ config('app.repository_url') }}" target="_blank" rel="noopener"
                    class="flex min-h-11 items-center gap-2 transition-colors hover:text-ink">
                    <x-icons.github class="size-4" />
                    {{ __('app.about.contribute_on_github') }}
                    <span class="sr-only">({{ __('app.common.opens_in_new_tab') }})</span>
                </a>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col" data-agent-config-id="{{ $agentConfig->id }}"
            data-history-disabled="{{ $agentConfig->history_is_disabled ? '1' : '0' }}"
            data-turn-limit="{{ $agentConfig->turn_limit }}" data-usage="{{ json_encode($usage) }}">
            <header class="flex items-center gap-x-4 border-b border-line px-4 py-2.5 md:px-8">
                <button type="button" @click="sidebarOpen = true" aria-label="{{ __('app.nav.open_menu') }}"
                    aria-controls="sidebar" :aria-expanded="sidebarOpen ? 'true' : 'false'"
                    class="-ml-2.5 grid size-11 shrink-0 place-items-center rounded-md text-muted hover:bg-raised hover:text-ink lg:hidden">
                    <x-icons.menu class="size-5" />
                </button>

                <h1 class="flex min-h-11 min-w-0 flex-1 items-center leading-tight font-medium md:text-lg">
                    <span class="line-clamp-2">{{ $agentConfig->name }}</span>
                </h1>

                @if (!empty($agentConfig->allowed_models))
                    <div class="flex min-w-0 items-center gap-2.5 text-[15px]">
                        <label for="model-select" class="text-muted max-md:sr-only">{{ __('app.common.model') }}</label>
                        <select id="model-select" name="model"
                            class="min-h-11 min-w-0 rounded-md border border-edge bg-ground px-2.5 max-md:max-w-32">
                            @foreach (collect($agentConfig->allowed_models)->sort()->values() as $model)
                                <option value="{{ $model }}">{{ $model }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <button type="button" data-new-chat aria-label="{{ __('app.chat.start_new_chat') }}"
                    class="min-h-11 shrink-0 text-bright lg:hidden">+ {{ __('app.common.new') }}</button>
            </header>

            <div id="messages-viewport" class="min-h-0 flex-1 overflow-y-auto scroll-smooth px-4 py-8 md:px-8">
                <div class="mx-auto max-w-175">
                    {{-- Must stay free of whitespace: the welcome text below shows while this is :empty. --}}
                    <div id="messages" role="log" aria-label="{{ __('app.chat.messages') }}"
                        class="peer flex flex-col gap-7"></div>
                    <div class="hidden pt-[14vh] text-center peer-empty:block">
                        <h2 class="text-[1.75rem] leading-tight font-medium text-balance">{{ __('app.chat.welcome') }}</h2>
                        @if ($agentConfig->description)
                            <p class="mt-2 text-muted">{{ $agentConfig->description }}</p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="px-4 pb-4 md:px-8">
                <div class="mx-auto flex max-w-175 flex-col gap-2.5">
                    <div id="turn-limit-banner" style="display: none;"
                        class="flex flex-wrap items-center justify-between gap-3.5 rounded-[10px] bg-surface px-5 py-4.5">
                        <p class="max-w-md">
                            {{ __('app.chat.turn_limit_reached') }} {{ __('app.chat.turn_limit_start_new') }}
                        </p>
                        <x-button data-new-chat>+ {{ __('app.chat.start_new_chat') }}</x-button>
                    </div>

                    <div id="usage-limit-banner" role="status" style="display: none;"
                        class="flex flex-col gap-1 rounded-[10px] bg-surface px-5 py-4.5">
                        <p data-slot="title" class="font-medium"></p>
                        <p data-slot="detail" class="max-w-xl text-pretty text-muted"></p>
                    </div>

                    <form id="chat-form">
                        <div id="edit-notice" style="display: none;"
                            class="flex items-center justify-between pb-1.5 text-[15px] text-muted">
                            <span>{{ __('app.chat.editing') }}</span>
                            <button id="cancel-edit-btn" type="button"
                                class="min-h-11 rounded-md px-3 transition-colors hover:bg-raised hover:text-ink">
                                {{ __('app.common.cancel_edit') }}
                            </button>
                        </div>
                        <div
                            class="flex items-end rounded-[10px] border border-edge bg-surface transition-colors focus-within:border-bright">
                            <label for="prompt" class="sr-only">{{ __('app.common.message') }}</label>
                            <textarea id="prompt" name="prompt" rows="1" aria-describedby="prompt-hint"
                                placeholder="{{ __('app.common.type_a_message') }}"
                                class="min-w-0 flex-1 resize-none bg-transparent px-4 py-4.5 leading-normal outline-none placeholder:text-muted"></textarea>
                            <button id="send-btn" type="submit" aria-label="{{ __('app.common.send') }}"
                                class="m-2 grid size-11 shrink-0 place-items-center rounded-md bg-deep text-bright transition hover:bg-deep-hover disabled:opacity-50">
                                <x-icons.arrow />
                            </button>
                        </div>
                        <p id="prompt-hint" class="sr-only">
                            {{ __('app.common.enter_to_send') }}. {{ __('app.common.shift_enter_new_line') }}.
                        </p>
                    </form>

                    <div class="flex flex-wrap justify-between gap-x-5 gap-y-0.5 text-[13px] text-muted">
                        <div class="flex flex-wrap items-center gap-x-5 gap-y-0.5">
                            <p id="turn-counter" class="empty:hidden data-low:text-bright"></p>
                            {{-- Filled by chat.js with what the student used of the selected model's allowance. --}}
                            <div id="usage-meter" hidden
                                class="group/usage flex items-center gap-2.5 data-[state=exhausted]:text-danger data-[state=low]:text-bright">
                                <div data-slot="meter" role="meter" aria-valuemin="0" aria-valuemax="100"
                                    class="h-1.5 w-16 overflow-hidden rounded-full bg-line">
                                    <div data-slot="bar"
                                        class="h-full rounded-full bg-muted transition-[width] duration-500 group-data-[state=exhausted]/usage:bg-danger group-data-[state=low]/usage:bg-bright">
                                    </div>
                                </div>
                                <p data-slot="label" class="tabular-nums"></p>
                            </div>
                        </div>
                        <p>{{ __('app.chat.ai_disclaimer') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <template id="tpl-user-message">
        <x-chat.user-message>
            <x-slot:actions>
                <div class="-mb-5 flex gap-1">
                    <x-chat.message-action class="edit-msg-btn" data-index="">
                        <x-icons.edit /> <span>{{ __('app.common.edit') }}</span>
                    </x-chat.message-action>
                    <x-chat.message-action class="copy-msg-btn" data-text="">
                        <x-icons.copy /> <span>{{ __('app.common.copy') }}</span>
                    </x-chat.message-action>
                </div>
            </x-slot:actions>
        </x-chat.user-message>
    </template>

    <template id="tpl-assistant-message">
        <x-chat.assistant-message>
            <x-slot:actions>
                <x-chat.message-action class="copy-msg-btn mt-1.5 -ml-1.5" data-text="">
                    <x-icons.copy /> <span>{{ __('app.common.copy') }}</span>
                </x-chat.message-action>
            </x-slot:actions>
        </x-chat.assistant-message>
    </template>

    <template id="tpl-error-message">
        <div role="alert" class="rounded-md bg-surface px-4 py-3 text-[15px] text-danger wrap-anywhere">
            <p data-slot="text"></p>
        </div>
    </template>

    <template id="tpl-conversation-item">
        <button type="button" data-conversation-id=""
            class="flex min-h-13 w-full flex-col justify-center rounded-md px-2.5 py-1.5 text-left transition-colors hover:bg-raised aria-[current=true]:bg-raised">
            <span data-slot="title" class="w-full truncate text-[15px]"></span>
            <span data-slot="time" class="text-[13px] text-muted"></span>
        </button>
    </template>

    <template id="tpl-no-conversations">
        <p class="px-2.5 text-[15px] text-muted">{{ __('app.chat.no_previous_chats') }}</p>
    </template>

    <template id="tpl-turn-counter-text">{{ __('app.chat.turn_counter') }}</template>
    <template id="tpl-session-expired">{{ __('app.chat.session_expired') }}</template>
    <template id="tpl-usage-counter">{{ __('app.chat.usage.counter') }}</template>
    <template id="tpl-usage-meter-label">{{ __('app.chat.usage.meter_label') }}</template>
    <template id="tpl-usage-details">{{ __('app.chat.usage.details') }}</template>
    <template id="tpl-usage-details-granted">{{ __('app.chat.usage.details_granted') }}</template>
    <template id="tpl-usage-limit-reached">{{ __('app.chat.usage.limit_reached') }}</template>
    <template id="tpl-usage-limit-detail">{{ __('app.chat.usage.limit_reached_detail') }}</template>
    <template id="tpl-usage-switch-model">{{ __('app.chat.usage.limit_switch_model') }}</template>

    <x-chat.templates />
@endsection
