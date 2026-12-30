@props([
    'model' => 'enabled',
    'onLabel' => __('app.common.enabled'),
    'offLabel' => __('app.common.disabled'),
])

<button type="button" role="switch" @click="{{ $model }} = !{{ $model }}" :aria-checked="{{ $model }} ? 'true' : 'false'"
    {{ $attributes->merge(['class' => 'group/toggle flex min-h-11 items-center gap-3 self-start text-left']) }}>
    <span
        class="flex h-[22px] w-10 shrink-0 items-center rounded-full border border-edge p-0.5 transition-colors group-aria-checked/toggle:bg-deep">
        <span
            class="size-4 rounded-full bg-muted transition group-aria-checked/toggle:translate-x-[18px] group-aria-checked/toggle:bg-bright"></span>
    </span>
    <span x-text="{{ $model }} ? @js($onLabel) : @js($offLabel)"></span>
</button>
