{{-- Small "i" icon with a tooltip on hover, click and keyboard focus. --}}
<button
    type="button"
    x-tooltip="{ content: @js($text), theme: $store.theme, hideOnClick: false }"
    aria-label="{{ $text }}"
    class="align-middle text-gray-400 hover:text-gray-500 focus:text-gray-500 dark:text-gray-500 dark:hover:text-gray-400"
>
    <x-filament::icon icon="heroicon-m-information-circle" class="size-4" />
</button>
