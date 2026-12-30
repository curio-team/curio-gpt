<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <meta name="theme-color" content="#17151b">

    <title>@yield('title', config('app.name', 'CurioGPT'))</title>

    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=jetbrains-mono:400|outfit:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>

<body class="relative isolate flex min-h-dvh flex-col bg-ground text-ink">
    @section('header')
        <x-site-header class="border-line" :show-navigation="$showNavigation ?? true" />
    @show

    <main class="flex min-h-0 flex-1 flex-col">
        @yield('content')
    </main>

    @section('footer')
        <x-site-footer />
    @show

    @stack('scripts')
    @livewireScriptConfig
</body>

</html>
