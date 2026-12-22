{{--
    Frame of a content page for visitors (pages, collection entries): SEO tags, the "Draft preview" bar for a logged-in admin,
    the title as <h1> with the dark-blue bar, then the content (slot).
    Props: seo (App\Support\Seo\PageSeo), title, preview (a draft), editUrl (admin only), hideTitle (homepage: the
    title only for screen readers).
--}}
@props(['seo', 'title', 'preview' => false, 'editUrl' => null, 'hideTitle' => false])

<x-site.layout>
    <x-slot:head>
        @include('seo.meta', ['seo' => $preview ? [...$seo, 'robots' => 'noindex, nofollow'] : $seo])
    </x-slot:head>

    @if ($preview)
        <div class="border-b border-esn-orange bg-esn-orange-tint">
            <div class="site-container flex flex-wrap items-center justify-between gap-x-6 gap-y-2 py-3 text-small">
                <p><strong>Draft preview.</strong> Only logged-in admins see this until it is published.</p>
                @if ($editUrl)
                    <a href="{{ $editUrl }}" class="font-bold text-primary underline decoration-2 underline-offset-4">Edit</a>
                @endif
            </div>
        </div>
    @endif

    <article {{ $attributes }}>
        <header @class(['sr-only' => $hideTitle, 'site-container pt-12 md:pt-16' => ! $hideTitle])>
            <h1 class="max-w-3xl font-display text-h1 font-semibold">{{ $title }}</h1>
            <span class="mt-4 block h-1 w-12 rounded-full bg-esn-dark-blue" aria-hidden="true"></span>
        </header>

        {{ $slot }}
    </article>
</x-site.layout>
