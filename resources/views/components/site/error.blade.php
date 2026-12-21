{{--
    Error page inside the site frame (used by errors/4xx: header, navigation and footer stay usable). errors/5xx is
    standalone instead, as it must work without the menu or the built assets.
    Slots: default = explanation; "actions" replaces the homepage button.
--}}
@props(['code', 'title'])

<x-site.layout>
    <x-slot:head>
        <title>{{ $title }}</title>
        <meta name="robots" content="noindex">
    </x-slot:head>

    <section class="site-container py-20 md:py-28">
        <div class="max-w-2xl">
            <x-site.error-code :code="$code" />
            <p class="eyebrow mt-4 text-muted">Error {{ $code }}</p>
            <h1 class="mt-2 font-display text-h1 font-semibold">{{ $title }}</h1>
            <div class="mt-4 text-lead text-muted">{{ $slot }}</div>
            <div class="mt-8 flex flex-wrap items-center gap-4">
                @isset($actions)
                    {{ $actions }}
                @else
                    <x-site.button :href="url('/')">Go to the homepage</x-site.button>
                @endisset
            </div>
        </div>
    </section>
</x-site.layout>
