@extends('layouts.app')

@section('title', ($errorCode ?? '') . ' – ' . ($title ?? __('app.errors.error')) . ' - ' . config('app.name',
    'CurioGPT'))

@section('content')
    <div class="flex flex-1 flex-col items-start justify-center gap-4 px-5 py-12 md:px-10">
        <p class="text-lg text-bright tabular-nums">{{ $errorCode ?? '500' }}</p>
        <h1 class="text-[clamp(2rem,4vw,3.25rem)] leading-tight font-semibold tracking-tight">
            {{ $title ?? __('app.errors.something_wrong') }}
        </h1>
        <p class="max-w-md text-lg text-muted">{{ $message ?? __('app.errors.unexpected_error') }}</p>
        <x-button :href="$redirectUrl ?? '/'" class="mt-3">
            {{ $redirectLabel ?? __('app.errors.go_back_home') }}
            <x-icons.arrow />
        </x-button>
    </div>
@endsection
