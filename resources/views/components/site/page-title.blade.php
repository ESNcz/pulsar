{{-- The title as <h1> with the dark-blue bar. Props: title, hidden (only for screen readers). --}}
@props(['title', 'hidden' => false])

<header @class(['sr-only' => $hidden, 'site-container pt-12 md:pt-16' => ! $hidden])>
    <h1 class="max-w-3xl font-display text-h1 font-semibold">{{ $title }}</h1>
    <span class="mt-4 block h-1 w-12 rounded-full bg-esn-dark-blue" aria-hidden="true"></span>
</header>
