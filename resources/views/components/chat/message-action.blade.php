{{-- Hidden until the message is hovered or the button is focused. Always visible on touch screens. --}}
<button type="button"
    {{ $attributes->merge(['class' => 'inline-flex min-h-8 items-center gap-1.5 rounded px-1.5 text-sm text-muted opacity-0 transition group-hover/message:opacity-100 hover:text-ink focus-visible:opacity-100 group-data-state/message:invisible pointer-coarse:opacity-100']) }}>
    {{ $slot }}
</button>
