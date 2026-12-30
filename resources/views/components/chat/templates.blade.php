{{-- Markup that the chat scripts clone, so that they do not need to know any styling or translations. --}}
<template id="tpl-code-block">
    <div class="chat-code-block">
        <div class="flex items-center justify-between pl-4 text-sm text-muted">
            <span data-slot="lang"></span>
            <button type="button" data-code=""
                class="copy-code-btn inline-flex min-h-11 items-center gap-1.5 px-4 transition-colors hover:text-ink">
                <x-icons.copy />
                <span>{{ __('app.common.copy') }}</span>
                <span class="sr-only">{{ __('app.common.code') }}</span>
            </button>
        </div>
        <pre><code class="hljs" data-slot="code"></code></pre>
    </div>
</template>

<template id="tpl-copied">
    <x-icons.check class="text-bright" />
    <span>{{ __('app.common.copied') }}</span>
</template>
