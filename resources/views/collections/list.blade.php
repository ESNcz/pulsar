{{--
    Collection template "List": one entry per row with image, date, title, tags and text.
    @var \Illuminate\Support\Collection<int, \App\Models\CollectionEntry> $items
--}}
<ul class="flex flex-col divide-y divide-line border-y border-line" role="list">
    @foreach ($items as $entry)
        <li data-collection-item>
            <article class="group/row relative flex flex-col gap-4 py-6 sm:flex-row sm:gap-6">
                @if ($entry->image)
                    <div class="flex h-40 shrink-0 items-center justify-center rounded-md border border-line bg-surface p-4 sm:h-32 sm:w-48">
                        <x-site.img :src="$entry->image->url" :srcset="$entry->image->srcset()" :sizes="$entry->image->sizesForHeight(128)" alt="" loading="lazy" class="max-h-full w-auto max-w-full object-contain" />
                    </div>
                @endif
                <div class="flex min-w-0 flex-col gap-2">
                    @if ($date = $entry->displayDate())
                        <time datetime="{{ $entry->date?->toDateString() }}" class="text-small text-muted">{{ $date }}</time>
                    @endif
                    <h3 class="font-display text-h4 font-semibold text-black">
                        <a href="{{ $entry->url() }}" class="decoration-esn-cyan decoration-2 underline-offset-4 group-hover/row:underline after:absolute after:inset-0">{{ $entry->title }}</a>
                    </h3>
                    <x-site.tags :tags="$entry->tags" />
                    @if ($text = $entry->excerpt(200))
                        <p class="max-w-3xl text-muted">{{ $text }}</p>
                    @endif
                </div>
            </article>
        </li>
    @endforeach
</ul>
