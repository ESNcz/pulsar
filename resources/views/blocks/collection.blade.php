{{--
    A list of the entries of a collection. They come from App\Support\Pages\PageBlocks; each template (logos, cards,
    list, portraits) has its own view in resources/views/collections. "Load more" is a plain link to the next page that
    resources/js/site/collections.js turns into an in-place load.
    @var string $id
    @var string $template logos | cards | list | portraits
    @var \Illuminate\Support\Collection<int, \App\Models\CollectionEntry> $items
    @var \Illuminate\Pagination\LengthAwarePaginator|null $paginator
    @var string|null $next_url "Load more"
--}}
{{-- The id lets "Load more" find this block in the next page's HTML. --}}
<section id="{{ $id }}" class="site-container" data-collection>
    <div data-collection-items>
        @if ($items->isEmpty())
            <p class="text-muted">Nothing here yet.</p>
        @else
            @include('collections.'.$template, ['items' => $items])
        @endif
    </div>

    @if ($paginator && $paginator->hasPages())
        <div class="mt-10">{{ $paginator->links('components.site.pagination') }}</div>
    @endif

    @if ($next_url)
        <div class="mt-10 flex justify-center" data-collection-more>
            <x-site.button variant="outline" :href="$next_url" data-collection-more-link>Load more</x-site.button>
        </div>
    @endif
</section>
