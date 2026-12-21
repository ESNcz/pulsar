{{--
    Heading of a page section: optional eyebrow (dark blue), title and a short bar in an ESN colour.
    color (the bar): cyan | magenta | green | orange | dark-blue; as: h2 | h3; align: left | center.
--}}
@props(['title', 'eyebrow' => null, 'color' => 'dark-blue', 'as' => 'h2', 'align' => 'left'])

@php
    $fill = match ($color) {
        'cyan' => 'bg-esn-cyan',
        'magenta' => 'bg-esn-magenta',
        'green' => 'bg-esn-green',
        'orange' => 'bg-esn-orange',
        default => 'bg-esn-dark-blue',
    };
@endphp

<div {{ $attributes->class(['mb-8', 'text-center' => $align === 'center']) }}>
    @if ($eyebrow)
        <p class="eyebrow mb-2 text-primary">{{ $eyebrow }}</p>
    @endif
    <{{ $as }} @class([
        'font-display font-semibold text-black',
        $as === 'h2' ? 'text-h2' : 'text-h3',
    ])>{{ $title }}</{{ $as }}>
    <span @class(['mt-4 block h-1 w-12 rounded-full', $fill, 'mx-auto' => $align === 'center']) aria-hidden="true"></span>
</div>
