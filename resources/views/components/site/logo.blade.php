{{-- The organisation's logo (stored file), or its name when there is none. --}}
@props(['organisation', 'class' => 'h-14'])

@if ($organisation['logo_url'])
    <img src="{{ $organisation['logo_url'] }}" alt="{{ $organisation['name'] }}" {{ $attributes->class([$class, 'w-auto']) }}>
@else
    <span {{ $attributes->class('font-display text-h3 leading-none font-semibold text-black') }}>{{ $organisation['name'] }}</span>
@endif
