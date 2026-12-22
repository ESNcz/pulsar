{{--
    The page of a collection's entry (App\Http\Controllers\CollectionEntryController) in the page frame: title, then
    image next to date, tags and summary, then its blocks. The same for every collection.
    @var \App\Models\CollectionEntry $entry
    @var array $seo App\Support\Seo\PageSeo::for()
    @var list<array{type: string, data: array}> $blocks App\Support\Pages\PageBlocks::for()
    @var bool $isPreview a draft, shown to a logged-in admin
    @var string|null $editUrl
--}}
@php($date = $entry->displayDate())

<x-site.page :seo="$seo" :title="$entry->title" :preview="$isPreview" :edit-url="$editUrl" :hide-title="! $entry->show_title">
    @if ($entry->image || $date || $entry->tags->isNotEmpty() || filled($entry->summary))
        <div class="site-container mt-10 flex flex-col gap-8 md:flex-row md:items-center md:gap-12">
            @if ($entry->image)
                <div class="flex h-64 shrink-0 items-center justify-center rounded-md border border-line bg-surface p-8 md:w-1/2 md:max-w-md">
                    <img src="{{ $entry->image->url }}" alt="{{ $entry->image->alt ?: $entry->title }}" class="max-h-full w-auto max-w-full object-contain">
                </div>
            @endif

            <div class="flex flex-col items-start gap-4 empty:hidden">
                @if ($date)
                    <time datetime="{{ $entry->date?->toDateString() }}" class="text-muted">{{ $date }}</time>
                @endif
                <x-site.tags :tags="$entry->tags" />
                @if (filled($entry->summary))
                    <p class="max-w-3xl whitespace-pre-line text-lead">{{ $entry->summary }}</p>
                @endif
            </div>
        </div>
    @endif

    <x-site.blocks :blocks="$blocks" />
</x-site.page>
