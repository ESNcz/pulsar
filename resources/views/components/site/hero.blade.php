{{--
    Page hero: colour panel with title, text and actions; optional photo on the right that fades into the panel (below
    1024px under the text). imagePosition: the photo's focus point (Media::objectPosition()). heading: h1 | h2.
    color: dark-blue (white text) | cyan | magenta | green | orange (black text – white fails contrast on them).
    Use tone="inverse" buttons on dark-blue.
    Slots: default = text; "actions" = buttons.
--}}
@props(['title', 'image' => null, 'imageAlt' => '', 'imagePosition' => '50% 50%', 'heading' => 'h1', 'color' => 'dark-blue'])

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
        <div class="absolute inset-y-0 right-0 -z-10 hidden w-[55%] lg:block">
            <img src="{{ $image }}" alt="{{ $imageAlt }}" class="size-full object-cover" style="object-position: {{ $imagePosition }}">
            <div class="absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r {{ $from }} to-transparent"></div>
        </div>
    @endif

    <div @class(['site-container py-16 md:py-24', 'lg:flex lg:min-h-[28rem] lg:items-center' => $image])>
        {{-- Next to the photo the text stays on the plain colour --}}
        <div @class(['max-w-xl lg:max-w-[42%]' => $image, 'max-w-3xl' => ! $image])>
            <{{ $heading }} class="font-display text-display font-bold break-words">{{ $title }}</{{ $heading }}>
            @if (trim($slot) !== '')
                <div class="mt-5 text-lead {{ $light ? 'text-white/90' : 'text-black/85' }}">{{ $slot }}</div>
            @endif
            @isset($actions)
                <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-3">{{ $actions }}</div>
            @endisset
        </div>
    </div>

    @if ($image)
        <img src="{{ $image }}" alt="{{ $imageAlt }}" class="aspect-[16/9] w-full object-cover lg:hidden" style="object-position: {{ $imagePosition }}">
    @endif
</section>
