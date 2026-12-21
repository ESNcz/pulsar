{{--
    Page hero: colour panel with title, text and actions; optional photo on the right that fades into the panel.
    color: dark-blue (white text) | cyan | magenta | green | orange (black text – white fails contrast on them).
    Use tone="inverse" buttons on dark-blue.
    Slots: default = text; "actions" = buttons.
--}}
@props(['title', 'image' => null, 'imageAlt' => '', 'color' => 'dark-blue'])

@php
    [$panel, $from, $light] = match ($color) {
        'cyan' => ['bg-esn-cyan text-black', 'from-esn-cyan', false],
        'green' => ['bg-esn-green text-black', 'from-esn-green', false],
        'orange' => ['bg-esn-orange text-black', 'from-esn-orange', false],
        'magenta' => ['bg-esn-magenta text-black', 'from-esn-magenta', false],
        default => ['bg-esn-dark-blue text-white', 'from-esn-dark-blue', true],
    };
@endphp

<section {{ $attributes->class(['relative isolate overflow-hidden', $panel]) }}>
    @if ($image)
        <div class="absolute inset-y-0 right-0 -z-10 hidden w-[55%] md:block">
            <img src="{{ $image }}" alt="{{ $imageAlt }}" class="size-full object-cover">
            <div class="absolute inset-y-0 left-0 w-1/2 bg-gradient-to-r {{ $from }} to-transparent"></div>
        </div>
    @endif

    <div class="site-container py-16 md:py-24">
        <div class="max-w-xl">
            <h1 class="font-display text-display font-bold">{{ $title }}</h1>
            @if (trim($slot) !== '')
                <div class="mt-5 text-lead {{ $light ? 'text-white/90' : 'text-black/85' }}">{{ $slot }}</div>
            @endif
            @isset($actions)
                <div class="mt-8 flex flex-wrap gap-3">{{ $actions }}</div>
            @endisset
        </div>
    </div>

    @if ($image)
        <img src="{{ $image }}" alt="" class="aspect-[16/9] w-full object-cover md:hidden" aria-hidden="true">
    @endif
</section>
