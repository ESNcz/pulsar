{{--
    Content card (news, events, partners in "cards" layout). The whole card is clickable when href is set.
    Slots: default = text; optional "badge" above the title.
--}}
@props(['title', 'href' => null, 'image' => null, 'imageAlt' => '', 'meta' => null, 'linkLabel' => 'Read more', 'newTab' => false])

<article {{ $attributes->class([
    'group/card relative flex flex-col overflow-hidden rounded-md border border-line bg-surface shadow-card transition',
    'hover:-translate-y-0.5 hover:shadow-card-hover focus-within:shadow-card-hover' => $href,
]) }}>
    @if ($image)
        <div class="aspect-[16/10] overflow-hidden bg-surface-muted">
            <img src="{{ $image }}" alt="{{ $imageAlt }}" loading="lazy" class="size-full object-cover transition-transform duration-300 group-hover/card:scale-[1.03]">
        </div>
    @endif

    <div class="flex flex-1 flex-col gap-2 p-5">
        @isset($badge)
            <div>{{ $badge }}</div>
        @endisset

        <h3 class="font-display text-h4 font-semibold text-black">
            @if ($href)
                <a href="{{ $href }}" class="after:absolute after:inset-0 focus-visible:outline-none" @if ($newTab) target="_blank" rel="noopener" @endif>{{ $title }}</a>
            @else
                {{ $title }}
            @endif
        </h3>

        @if ($meta)
            <p class="text-small text-muted">{{ $meta }}</p>
        @endif

        @if (trim($slot) !== '')
            <div class="text-base text-muted">{{ $slot }}</div>
        @endif

        @if ($href && $linkLabel)
            <span class="mt-auto inline-flex items-center gap-1.5 pt-2 text-small font-bold text-primary" aria-hidden="true">
                {{ $linkLabel }}
                <svg class="size-4 transition-transform group-hover/card:translate-x-0.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.64l-4.22-3.97a.75.75 0 0 1 1.03-1.09l5.5 5.18a.75.75 0 0 1 0 1.1l-5.5 5.18a.75.75 0 1 1-1.03-1.1l4.22-3.97H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>
            </span>
        @endif
    </div>
</article>
