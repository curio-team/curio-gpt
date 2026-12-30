@props(['name', 'active'])

{{-- Expects an ancestor with a `tab` state. Opens itself when the browser rejects a field inside it. --}}
<div role="tabpanel" id="panel-{{ $name }}" aria-labelledby="tab-{{ $name }}" x-show="tab === @js($name)"
    @invalid.capture="tab = @js($name); $nextTick(() => $root.querySelector(':invalid:not(fieldset)')?.focus())" @if ($name !== $active) x-cloak @endif {{ $attributes }}>
    {{ $slot }}
</div>
