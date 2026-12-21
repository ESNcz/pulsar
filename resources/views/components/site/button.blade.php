{{--
    Button, or a link that looks like one. One size (48px tall, 16px bold text) for every style:
    variant: solid | outline | text. tone: default (on light backgrounds) | inverse (on dark blue or dark photos).
    arrow: adds a trailing arrow. With href it renders <a>, otherwise <button>; disabled works for both.
--}}
@props(['href' => null, 'variant' => 'solid', 'tone' => 'default', 'arrow' => false, 'disabled' => false])

@php
    $inverse = $tone === 'inverse';
    $classes = [
        'group/button inline-flex h-12 items-center justify-center gap-2 rounded-sm text-base font-bold whitespace-nowrap transition-colors',
        match ($variant) {
            'outline' => $inverse
                ? 'border-2 border-white px-6 text-white hover:bg-white hover:text-primary'
                : 'border-2 border-primary px-6 text-primary hover:bg-primary hover:text-white',
            'text' => ($inverse ? 'text-white hover:decoration-white' : 'text-primary hover:decoration-esn-cyan')
                .' underline decoration-transparent decoration-2 underline-offset-4',
            default => $inverse
                ? 'bg-white px-6 text-primary hover:bg-esn-dark-blue-tint'
                : 'bg-primary px-6 text-white hover:bg-primary-hover',
        },
        'pointer-events-none opacity-50' => $disabled,
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" @if ($disabled) aria-disabled="true" tabindex="-1" @endif {{ $attributes->class($classes) }}>
@else
    <button {{ $attributes->merge(['type' => 'button'])->class($classes) }} @disabled($disabled)>
@endif
    {{ $slot }}
    @if ($arrow)
        <svg class="size-4 transition-transform group-hover/button:translate-x-0.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.64l-4.22-3.97a.75.75 0 0 1 1.03-1.09l5.5 5.18a.75.75 0 0 1 0 1.1l-5.5 5.18a.75.75 0 1 1-1.03-1.1l4.22-3.97H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>
    @endif
@if ($href)
    </a>
@else
    </button>
@endif
