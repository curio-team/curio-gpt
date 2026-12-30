@extends('layouts.app')

@section('title', __('app.home.title') . ' - ' . config('app.name', 'CurioGPT'))

@push('head')
    @vite(['resources/js/sphere.js'])
@endpush

@section('header')
    <x-site-header class="border-transparent" />
@endsection

@section('content')
    <canvas data-sphere aria-hidden="true" class="absolute inset-0 -z-10 size-full text-bright"></canvas>

    <div class="flex flex-1 flex-col justify-center gap-4 px-5 pt-76 pb-8 md:px-10 md:py-8">
        <h1 class="max-w-[8.6em] text-[clamp(2.375rem,4.4vw,4rem)] leading-[1.05] font-semibold tracking-tight">
            {{ __('app.home.headline') }}
        </h1>
        <p class="text-lg text-muted">
            @if ($agents->isNotEmpty())
                {{ __('app.home.select_agent_to_start') }}
            @elseif ($closedAgents->isNotEmpty())
                {{ __('app.home.agents_closed') }}
            @else
                {{ __('app.home.no_agents_shared') }}
            @endif
        </p>
    </div>

    @if ($agents->isEmpty() && $closedAgents->isNotEmpty())
        <ul aria-label="{{ __('app.home.closed_agents') }}"
            class="grid grid-cols-[repeat(auto-fit,minmax(min(15rem,100%),1fr))] gap-4 px-5 pb-12 md:px-10">
            @foreach ($closedAgents as $agent)
                <li class="flex w-full flex-col justify-between gap-3 rounded-md border border-muted/40 px-5 py-5 md:min-h-34">
                    <span class="flex items-center gap-3 text-xl leading-tight font-semibold text-muted">
                        @if ($agent->image_url)
                            <img src="{{ $agent->image_url }}" alt="" class="size-9 shrink-0 rounded-md object-cover opacity-60">
                        @endif
                        <span class="min-w-0 flex-1 wrap-anywhere">{{ $agent->name }}</span>
                    </span>
                    <span class="leading-snug text-muted">{{ $agent->openingHoursLabel() }}</span>
                </li>
            @endforeach
        </ul>
    @endif

    @if ($agents->isNotEmpty())
        <ul aria-label="{{ __('app.home.choose_agent') }}"
            class="grid grid-cols-[repeat(auto-fit,minmax(min(15rem,100%),1fr))] gap-4 px-5 pb-12 md:px-10">
            @foreach ($agents as $agent)
                <li class="flex">
                    <a href="{{ route('chat.show', $agent) }}"
                        class="group flex w-full flex-col justify-between gap-3 rounded-md bg-raised px-5 py-5 transition-colors duration-200 hover:bg-deep focus-visible:bg-deep md:min-h-34">
                        <span
                            class="flex items-center gap-3 text-xl leading-tight font-semibold transition-colors duration-200 group-hover:text-bright group-focus-visible:text-bright">
                            @if ($agent->image_url)
                                <img src="{{ $agent->image_url }}" alt="" class="size-9 shrink-0 rounded-md object-cover">
                            @endif
                            <span class="min-w-0 flex-1 wrap-anywhere">{{ $agent->name }}</span>
                            <x-icons.arrow class="text-bright" />
                        </span>
                        @if ($agent->description)
                            <span
                                class="leading-snug text-muted transition-colors duration-200 group-hover:text-white group-focus-visible:text-white">
                                {{ $agent->description }}
                            </span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
@endsection

@section('footer')
    <x-contribute />
@endsection
