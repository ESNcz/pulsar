{{--
    Collection template "Logos": image and title.
    @var \Illuminate\Support\Collection<int, \App\Models\CollectionEntry> $items
--}}
<ul class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6" role="list">
    @foreach ($items as $entry)
        <li data-collection-item>
            <a href="{{ $entry->url() }}" class="flex h-full flex-col items-center gap-3 rounded-md border border-line bg-surface p-4 text-center transition hover:shadow-card-hover">
                <span class="flex h-20 w-full items-center justify-center">
                    @if ($entry->image)
                        <x-site.img :src="$entry->image->url" :srcset="$entry->image->srcset()" :sizes="$entry->image->sizesForHeight(80)" alt="" loading="lazy" class="max-h-full w-auto max-w-full object-contain" />
                    @endif
                </span>
                <span class="text-small font-bold text-black">{{ $entry->title }}</span>
            </a>
        </li>
    @endforeach
</ul>
