{{--
    Heading of a page section: optional eyebrow, title and a short bar in an ESN colour.
    color: cyan | magenta | green | orange | dark-blue; as: h2 | h3; align: left | center.
--}}
@props(['title', 'eyebrow' => null, 'color' => 'dark-blue', 'as' => 'h2', 'align' => 'left'])

@php
    [$text, $fill] = match ($color) {
        'cyan' => ['text-esn-cyan-text', 'bg-esn-cyan'],
        'magenta' => ['text-esn-magenta-text', 'bg-esn-magenta'],
        'green' => ['text-esn-green-text', 'bg-esn-green'],
        'orange' => ['text-esn-orange-text', 'bg-esn-orange'],
        default => ['text-esn-dark-blue', 'bg-esn-dark-blue'],
    };
@endphp

<div {{ $attributes->class(['mb-8', 'text-center' => $align === 'center']) }}>
    @if ($eyebrow)
        <p class="eyebrow mb-2 {{ $text }}">{{ $eyebrow }}</p>
    @endif
    <{{ $as }} @class([
        'font-display font-semibold text-black',
        $as === 'h2' ? 'text-h2' : 'text-h3',
    ])>{{ $title }}</{{ $as }}>
    <span @class(['mt-4 block h-1 w-12 rounded-full', $fill, 'mx-auto' => $align === 'center']) aria-hidden="true"></span>
</div>
