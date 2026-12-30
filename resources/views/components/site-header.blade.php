@props([
    'showNavigation' => true,
])

<header
    {{ $attributes->merge(['class' => 'flex flex-wrap items-center justify-between gap-x-7 gap-y-1 border-b px-5 py-3 md:px-10']) }}>
    <x-logo />

    @if ($showNavigation)
        <nav aria-label="{{ __('app.nav.main') }}" class="flex flex-wrap items-center gap-x-5 text-muted md:gap-x-7">
            @auth
                @if (auth()->user()->isTeacher())
                    <x-nav-link route="teacher.agents.index" active="teacher.agents.*">
                        {{ __('app.nav.manage_agents') }}
                    </x-nav-link>
                    <x-nav-link route="teacher.chats.index" :active="['teacher.chats.*', 'teacher.usage.*']">
                        {{ __('app.nav.monitoring') }}
                    </x-nav-link>
                    <x-nav-link route="teacher.observations.index" active="teacher.observations.*">
                        {{ __('app.nav.observations') }}
                    </x-nav-link>
                @endif
                <span class="hidden md:inline">{{ auth()->user()->name }}</span>
            @else
                <x-button :href="route('login')">{{ __('app.nav.log_in') }}</x-button>
            @endauth
        </nav>
    @endif
</header>
