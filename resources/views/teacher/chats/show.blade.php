@extends('layouts.app')

@section('title', __('app.teacher.chats.show.page_title', ['student' => $conversation->student_name ??
    __('app.common.unknown')]) . ' - ' . config('app.name', 'CurioGPT'))

@push('head')
    @vite(['resources/js/teacher-chat.js'])
@endpush

@section('content')
    <x-page width="max-w-195" :heading="$conversation->title" :back="route('teacher.chats.index')" :back-label="__('app.teacher.chats.show.back')">
        <p class="-mt-5 mb-8 text-[15px] text-muted">
            {{ $conversation->student_name ?? __('app.common.unknown_student') }},
            {{ $conversation->agent_name ?? __('app.common.no_agent') }}
            <x-timestamp :date="$conversation->updated_at" class="block" />
        </p>

        @if ($messages->isEmpty())
            <x-empty>{{ __('app.teacher.chats.show.no_messages') }}</x-empty>
        @else
            <div class="flex flex-col gap-7 border-t border-line pt-8">
                @foreach ($messages as $message)
                    @if ($message->role === 'user')
                        <x-chat.user-message>{{ $message->content }}</x-chat.user-message>
                    @elseif ($message->role === 'assistant')
                        <x-chat.assistant-message markdown>{{ $message->content }}</x-chat.assistant-message>
                    @endif
                @endforeach
            </div>
        @endif
    </x-page>

    <x-chat.templates />
@endsection
