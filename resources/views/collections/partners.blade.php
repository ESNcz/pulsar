{{--
    Partners (App\Support\Collections\PartnersCollection), by the block's layout. Every item links to the partner's
    own page (/partners/{slug}), which has the whole description and the links.
    logos   – logo and name;
    summary – logo, name and the start of the description, side by side;
    cards   – after the event cards of the design (style 3): category bar, logo, name, two lines of text, "More".
    @var \Illuminate\Support\Collection<int, \App\Models\Partner> $items
    @var array{layout?: string} $options
--}}
@php
    $layout = in_array($options['layout'] ?? null, ['logos', 'summary', 'cards'], true) ? $options['layout'] : 'cards';
    $logo = fn (\App\Models\Partner $partner, string $class): string => $partner->logo
        ? '<img src="'.e($partner->logo->url).'" alt="" loading="lazy" class="'.$class.'">'
        : '';
@endphp

@if ($items->isEmpty())
    <p class="text-muted">No partners yet.</p>
@elseif ($layout === 'logos')
    <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6" role="list">
        @foreach ($items as $partner)
            <li data-collection-item>
                <a href="{{ $partner->url() }}" class="flex h-full flex-col items-center gap-3 rounded-md border border-line bg-surface p-4 text-center transition hover:shadow-card-hover">
                    <span class="flex aspect-[3/2] w-full items-center justify-center">{!! $logo($partner, 'max-h-full w-auto max-w-full object-contain') !!}</span>
                    <span class="text-small font-bold text-black">{{ $partner->name }}</span>
                </a>
            </li>
        @endforeach
    </ul>
@elseif ($layout === 'summary')
    <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" role="list">
        @foreach ($items as $partner)
            <li data-collection-item>
                <a href="{{ $partner->url() }}" class="flex h-full items-start gap-4 rounded-md border border-line bg-surface p-4 transition hover:shadow-card-hover">
                    <span class="flex size-16 shrink-0 items-center justify-center">{!! $logo($partner, 'max-h-full w-auto max-w-full object-contain') !!}</span>
                    <span class="flex flex-col gap-1">
                        <span class="font-display text-h5 font-semibold text-black">{{ $partner->name }}</span>
                        @if ($text = \App\Support\Seo\PageSeo::excerpt($partner->description, 140))
                            <span class="text-small text-muted">{{ $text }}</span>
                        @endif
                    </span>
                </a>
            </li>
        @endforeach
    </ul>
@else
    <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4" role="list">
        @foreach ($items as $partner)
            @php($category = $partner->categories->sortBy('sort')->first())
            <li data-collection-item>
                <article class="group/card relative flex h-full flex-col overflow-hidden rounded-md border border-line bg-surface transition hover:shadow-card-hover focus-within:shadow-card-hover">
                    {{-- Every card has the bar, so the cards of a row line up. --}}
                    <x-site.badge :color="$category?->colour() ?? 'neutral'" bar>{{ $category->name ?? 'Partner' }}</x-site.badge>
                    <div class="flex aspect-[16/10] items-center justify-center border-b border-line bg-surface-muted p-6">
                        @if ($partner->logo)
                            {!! $logo($partner, 'max-h-full w-auto max-w-full object-contain') !!}
                        @else
                            <span class="text-center font-display text-h4 font-semibold text-muted" aria-hidden="true">{{ $partner->name }}</span>
                        @endif
                    </div>
                    <div class="flex flex-1 flex-col gap-2 p-5">
                        <h3 class="font-display text-h5 font-semibold text-black">
                            <a href="{{ $partner->url() }}" class="after:absolute after:inset-0 focus-visible:outline-none">{{ $partner->name }}</a>
                        </h3>
                        @if ($text = \App\Support\Seo\PageSeo::excerpt($partner->description, 100))
                            <p class="line-clamp-2 text-small text-muted">{{ $text }}</p>
                        @endif
                        <span class="mt-auto inline-flex items-center gap-1.5 pt-2 text-small font-bold text-primary" aria-hidden="true">
                            More
                            <svg class="size-4 transition-transform group-hover/card:translate-x-0.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.64l-4.22-3.97a.75.75 0 0 1 1.03-1.09l5.5 5.18a.75.75 0 0 1 0 1.1l-5.5 5.18a.75.75 0 1 1-1.03-1.1l4.22-3.97H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>
                        </span>
                    </div>
                </article>
            </li>
        @endforeach
    </ul>
@endif
