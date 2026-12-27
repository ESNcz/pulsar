{{--
    A 48px square button with only an icon, e.g. the arrows of the gallery. icon: left | right | close; label: what it
    does, for screen readers. aria-disabled="true" makes it look disabled but keeps the keyboard focus.
--}}
@props(['icon', 'label'])

<button
    aria-label="{{ $label }}"
    {{ $attributes->merge(['type' => 'button'])->class('grid size-12 shrink-0 place-items-center rounded-sm bg-surface-muted text-primary transition-colors not-aria-disabled:hover:bg-primary not-aria-disabled:hover:text-white aria-disabled:cursor-default aria-disabled:opacity-40') }}
>
    <svg @class(['size-5', 'rotate-180' => $icon === 'left']) viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
        @if ($icon === 'close')
            <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z"/>
        @else
            <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.64l-4.22-3.97a.75.75 0 0 1 1.03-1.09l5.5 5.18a.75.75 0 0 1 0 1.1l-5.5 5.18a.75.75 0 1 1-1.03-1.1l4.22-3.97H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/>
        @endif
    </svg>
</button>
