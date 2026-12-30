@props(['id'])

<label x-show="matches(@js($id))"
    class="flex min-h-11 cursor-pointer items-center gap-3 py-2 pr-4 pl-10 transition-colors hover:bg-raised">
    <input type="checkbox" value="{{ $id }}" x-model="selected" class="size-[18px] shrink-0 accent-bright">
    {{ $slot }}
</label>
