{{--
    Collection template "Portraits" (board, team): a square photo cut around its focus point, title, two lines of text.
    @var \Illuminate\Support\Collection<int, \App\Models\CollectionEntry> $items
--}}
<ul class="grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-3 sm:gap-x-6 lg:grid-cols-4" role="list">
    @foreach ($items as $entry)
        <li data-collection-item>
            <article class="group/card relative flex flex-col gap-3">
                <div class="flex aspect-square items-center justify-center overflow-hidden rounded-md bg-surface-muted">
                    @if ($entry->image)
                        {{-- A wide photo is shown at the height of the square, so wider than the box --}}
                        @php($zoom = $entry->image->height > 0 ? round(max(1, $entry->image->width / $entry->image->height), 2) : 1)
                        <x-site.img
                            :src="$entry->image->url"
                            :srcset="$entry->image->srcset()"
                            :sizes="'(min-width: 76rem) calc(18rem * '.$zoom.'), (min-width: 1024px) calc(25vw * '.$zoom.'), (min-width: 640px) calc(33vw * '.$zoom.'), calc(50vw * '.$zoom.')'"
                            alt=""
                            loading="lazy"
                            class="size-full object-cover transition-transform duration-300 group-hover/card:scale-[1.03]"
                            style="object-position: {{ $entry->image->objectPosition() }}"
                        />
                    @else
                        <span class="p-4 text-center font-display text-h4 font-semibold text-muted" aria-hidden="true">{{ $entry->title }}</span>
                    @endif
                </div>
                <div>
                    <h3 class="font-display text-h5 font-semibold text-black">
                        <a href="{{ $entry->url() }}" class="group-hover/card:text-primary after:absolute after:inset-0">{{ $entry->title }}</a>
                    </h3>
                    @if ($text = $entry->excerpt(100))
                        <p class="mt-1 line-clamp-2 text-small text-muted">{{ $text }}</p>
                    @endif
                </div>
            </article>
        </li>
    @endforeach
</ul>
