{{--
    Collection template "Cards", after the event cards of the design (style 3): image, title, two lines of text, "More".
    @var \Illuminate\Support\Collection<int, \App\Models\CollectionEntry> $items
--}}
<ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4" role="list">
    @foreach ($items as $entry)
        <li data-collection-item>
            <article class="group/card relative flex h-full flex-col overflow-hidden rounded-md border border-line bg-surface transition hover:shadow-card-hover focus-within:shadow-card-hover">
                {{-- A fixed height (not a ratio): every image box is equally tall. White, as logos are made for white. --}}
                <div class="flex h-40 items-center justify-center border-b border-line bg-surface p-6">
                    @if ($entry->image)
                        <x-site.img :src="$entry->image->url" :srcset="$entry->image->srcset()" :sizes="$entry->image->sizesForHeight(112)" alt="" loading="lazy" class="max-h-full w-auto max-w-full object-contain" />
                    @else
                        <span class="text-center font-display text-h4 font-semibold text-muted" aria-hidden="true">{{ $entry->title }}</span>
                    @endif
                </div>
                <div class="flex flex-1 flex-col gap-2 bg-surface-muted p-5">
                    <h3 class="font-display text-h5 font-semibold text-black">
                        <a href="{{ $entry->url() }}" class="after:absolute after:inset-0 focus-visible:outline-none">{{ $entry->title }}</a>
                    </h3>
                    @if ($text = $entry->excerpt(100))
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
