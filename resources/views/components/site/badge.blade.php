{{--
    Small label (category, tag). colour: cyan | magenta | green | orange | dark-blue | neutral | on-dark (outline, for a dark blue background). Only dark blue takes
    white text; on the other fills white fails contrast (magenta 4.25:1), so they take black.
--}}
@props(['color' => 'neutral'])

<span {{ $attributes->class([
    'inline-flex items-center rounded-sm px-2 py-0.5 text-eyebrow font-bold tracking-wide uppercase',
    match ($color) {
        'cyan' => 'bg-esn-cyan text-black',
        'magenta' => 'bg-esn-magenta text-black',
        'green' => 'bg-esn-green text-black',
        'orange' => 'bg-esn-orange text-black',
        'dark-blue' => 'bg-esn-dark-blue text-white',
        'on-dark' => 'border border-white text-white',
        default => 'bg-surface-muted text-muted',
    },
]) }}>{{ $slot }}</span>
