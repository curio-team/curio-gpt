@props(['markdown' => false])

<div class="group/message flex items-start gap-4">
    <x-assistant-mark />
    <div class="min-w-0 flex-1">
        <p data-slot="status" class="hidden text-muted group-data-[state=thinking]/message:block">{{ __('app.chat.thinking') }}</p>
        <div data-slot="content" class="prose-chat" @if ($markdown) data-md-source @endif>{{ $slot }}</div>
        {{ $actions ?? '' }}
    </div>
</div>
