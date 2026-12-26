{{--
    The page of a collection's entry (App\Http\Controllers\CollectionEntryController) in the page frame: its top in the
    collection's layout (App\Enums\EntryLayout, entries/tops), then its blocks.
    @var \App\Models\CollectionEntry $entry
    @var array $seo App\Support\Seo\PageSeo::for()
    @var list<array{type: string, data: array}> $blocks App\Support\Pages\PageBlocks::for()
    @var bool $isPreview a draft, shown to a logged-in admin
    @var string|null $editUrl
--}}
@php($layout = $entry->collection->layout)

<x-site.page :seo="$seo" :preview="$isPreview" :edit-url="$editUrl" @class(['blocks-centred' => $layout !== \App\Enums\EntryLayout::Standard])>
    @include($layout->view())

    <x-site.blocks :blocks="$blocks" />
</x-site.page>
