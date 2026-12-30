@extends('layouts.app')

@section('title', __('app.teacher.observations.title') . ' - ' . config('app.name', 'CurioGPT'))

{{--
    Wide screens show the list next to the selected observation, and switch between them without leaving the page.
    Narrow screens show either the list, or (when an observation was opened) that observation.
--}}
@section('content')
    <x-page :heading="__('app.teacher.observations.title')">
        @if ($observations->isEmpty())
            <x-empty>{{ __('app.teacher.observations.no_observations_yet') }}</x-empty>
        @else
            <div x-data="readingPane(@js($selectedId))" class="grid items-start gap-8 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] lg:gap-10">
                <div @class(['max-lg:hidden' => $isDetail])>
                    <ul class="flex flex-col gap-0.5" aria-label="{{ __('app.teacher.observations.title') }}">
                        @foreach ($observations as $observation)
                            <li>
                                <a href="{{ route('teacher.observations.show', $observation->id) }}"
                                    @click="open($event, @js($observation->id))"
                                    aria-current="{{ $observation->id === $selectedId ? 'true' : 'false' }}"
                                    :aria-current="selected === @js($observation->id) ? 'true' : 'false'"
                                    class="grid min-h-16 grid-cols-[minmax(0,1fr)_auto] content-center gap-x-4 rounded-md px-4 py-2.5 transition-colors hover:bg-raised lg:aria-[current=true]:bg-raised">
                                    <span class="truncate font-medium">{{ $observation->student_name ?? __('app.common.unknown_student') }}</span>
                                    <x-timestamp :date="$observation->created_at" class="text-sm leading-6 text-muted" />
                                    <span class="col-span-2 truncate text-[15px] text-muted">
                                        {{ collect([$observation->category, $observation->agent_name])->filter()->implode(', ') }}
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    {{ $observations->links() }}
                </div>

                <div @class(['lg:sticky lg:top-8', 'max-lg:hidden' => !$isDetail])>
                    <a href="{{ $observations->url($observations->currentPage()) }}"
                        class="mb-2 inline-flex min-h-11 items-center gap-2 text-[15px] text-muted transition-colors hover:text-ink lg:hidden">
                        <x-icons.arrow class="size-2.5 -rotate-135" />
                        {{ __('app.teacher.observations.back') }}
                    </a>

                    @foreach ($observations as $observation)
                        <article :class="{ hidden: selected !== @js($observation->id) }" @class([
                            'rounded-[10px] bg-surface p-6 md:p-8',
                            'hidden' => $observation->id !== $selectedId,
                        ])>
                            <h2 class="text-xl leading-snug font-semibold wrap-anywhere">
                                {{ $observation->student_name ?? __('app.common.unknown_student') }}
                            </h2>
                            <p class="mt-1 text-[15px] text-muted">
                                {{ collect([$observation->category, $observation->agent_name])->filter()->implode(', ') }}
                                <x-timestamp :date="$observation->created_at" class="block" />
                            </p>
                            <p class="mt-5 max-w-[34em] text-[17px] leading-relaxed text-pretty wrap-anywhere whitespace-pre-wrap">{{ $observation->content }}</p>
                            @if ($observation->conversation_id)
                                <a href="{{ route('teacher.chats.show', $observation->conversation_id) }}"
                                    class="mt-4 inline-flex min-h-11 items-center gap-2.5 text-bright underline-offset-4 hover:underline">
                                    {{ __('app.teacher.observations.view_related_conversation') }}
                                    <x-icons.arrow class="size-2.5" />
                                </a>
                            @endif
                        </article>
                    @endforeach
                </div>
            </div>
        @endif
    </x-page>
@endsection
