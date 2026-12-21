{{--
    Small label (category, tag). colour: cyan | magenta | green | orange | dark-blue | neutral. Only dark blue takes
    white text; on the other fills white fails contrast (magenta 4.25:1), so they take black.
    bar: full width, square corners – the category bar on top of a card.
--}}
@props(['color' => 'neutral', 'bar' => false])

<span {{ $attributes->class([
    'items-center text-eyebrow font-bold tracking-wide uppercase',
    $bar ? 'flex w-full px-5 py-2.5' : 'inline-flex rounded-sm px-2 py-0.5',
    match ($color) {
        'cyan' => 'bg-esn-cyan text-black',
        'magenta' => 'bg-esn-magenta text-black',
        'green' => 'bg-esn-green text-black',
        'orange' => 'bg-esn-orange text-black',
        'dark-blue' => 'bg-esn-dark-blue text-white',
        default => 'bg-surface-muted text-muted',
    },
]) }}>{{ $slot }}</span>
