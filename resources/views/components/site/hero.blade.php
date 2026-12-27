{{--
    Page hero: colour panel with title, text and actions; optional photo on the right that fades into the panel (below
    1024px under the text). imagePosition: the photo's focus point (Media::objectPosition()), imageSrcset: its
    smaller versions (Media::srcset()). heading: h1 | h2.
    href makes the whole hero a link, with "Read more" (not together with actions). lazy: the photo loads when near.
    color: dark-blue (white text) | cyan | magenta | green | orange (black text – white fails contrast on them).
    Use tone="inverse" buttons on dark-blue.
    Slots: default = text; "actions" = buttons.
--}}
@props(['title', 'image' => null, 'imageSrcset' => null, 'imageAlt' => '', 'imagePosition' => '50% 50%', 'heading' => 'h1', 'href' => null, 'lazy' => false, 'color' => 'dark-blue'])

@php
    [$panel, $from, $light] = match ($color) {
        'cyan' => ['bg-esn-cyan text-black', 'from-esn-cyan', false],
        'green' => ['bg-esn-green text-black', 'from-esn-green', false],
        'orange' => ['bg-esn-orange text-black', 'from-esn-orange', false],
        'magenta' => ['bg-esn-magenta text-black', 'from-esn-magenta', false],
        default => ['bg-esn-dark-blue text-white', 'from-esn-dark-blue', true],
    };
    // The same for both <img> below (one is always hidden), so browsers load the photo once.
    $sizes = '(min-width: 1024px) 55vw, 100vw';
@endphp

<section {{ $attributes->class(['group/hero relative isolate flex flex-col overflow-hidden', $panel]) }}>
    @if ($image)
        <div class="absolute inset-y-0 right-0 -z-10 hidden w-[55%] lg:block">
            <x-site.img :src="$image" :srcset="$imageSrcset" :sizes="$sizes" :loading="$lazy ? 'lazy' : null" :alt="$imageAlt" class="size-full object-cover" style="object-position: {{ $imagePosition }}" />
            <div class="absolute inset-y-0 left-0 w-1/3 bg-gradient-to-r {{ $from }} to-transparent"></div>
        </div>
    @endif

    <div @class(['site-container flex-1 py-16 md:py-24', 'lg:flex lg:min-h-[28rem] lg:items-center' => $image])>
        {{-- Next to the photo the text stays on the plain colour --}}
        <div @class(['max-w-xl lg:max-w-[42%]' => $image, 'max-w-3xl' => ! $image])>
            <{{ $heading }} class="font-display text-display font-bold break-words">
                @if ($href)
                    @php($external = preg_match('#^https?://#i', $href) === 1)
                    <a href="{{ $href }}" class="after:absolute after:inset-0" @if ($external) target="_blank" rel="noopener" @endif>{{ $title }}</a>
                @else
                    {{ $title }}
                @endif
            </{{ $heading }}>
            @if (trim($slot) !== '')
                <div class="mt-5 text-lead {{ $light ? 'text-white/90' : 'text-black/85' }}">{{ $slot }}</div>
            @endif
            @if ($href)
                <p class="mt-6 font-bold underline decoration-transparent decoration-2 underline-offset-4 transition-colors group-hover/hero:decoration-current" aria-hidden="true">Read more →</p>
            @endif
            @isset($actions)
                <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-3">{{ $actions }}</div>
            @endisset
        </div>
    </div>

    @if ($image)
        <x-site.img :src="$image" :srcset="$imageSrcset" :sizes="$sizes" :loading="$lazy ? 'lazy' : null" :alt="$imageAlt" class="aspect-[16/9] w-full object-cover lg:hidden" style="object-position: {{ $imagePosition }}" />
    @endif
</section>
