<div class="group/message flex flex-col items-end gap-1">
    <div data-slot="text"
        class="max-w-[85%] rounded-[10px] bg-raised px-4 py-2.5 leading-normal wrap-anywhere whitespace-pre-wrap sm:max-w-[80%]">{{ $slot }}</div>
    {{ $actions ?? '' }}
</div>
