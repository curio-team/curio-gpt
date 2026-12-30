{{--
    A pull request in Curio's dots: a branch leaves the main line and is merged back into it.
    `pathLength` is the number of dots on a line. They move towards the merge while a link in `group/contribute` is active.
--}}
<svg viewBox="0 0 312 72" fill="none" stroke-linecap="round" stroke-dasharray="0 1" aria-hidden="true"
    {{ $attributes->merge(['class' => 'shrink-0 overflow-visible']) }}>
    <path d="M0 64H312" pathLength="16" stroke-width="7" class="stroke-edge" />
    <path d="M52 64C84 64 78 10 116 10H196C234 10 228 64 260 64" pathLength="13" stroke-width="12"
        class="stroke-deep-hover transition-[stroke] duration-200 group-has-[a:hover,a:focus-visible]/contribute:stroke-bright motion-safe:group-has-[a:hover,a:focus-visible]/contribute:animate-merge" />
</svg>
