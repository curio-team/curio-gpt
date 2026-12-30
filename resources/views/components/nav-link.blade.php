@props(['route', 'active'])

<a href="{{ route($route) }}" @if (request()->routeIs($active)) aria-current="page" @endif
    {{ $attributes->merge(['class' => 'flex min-h-11 items-center border-y-2 border-transparent transition-colors hover:text-ink aria-[current=page]:border-b-bright aria-[current=page]:text-ink']) }}>
    {{ $slot }}
</a>
