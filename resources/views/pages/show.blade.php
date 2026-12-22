{{--
    A page for visitors: its blocks in the page frame (App\Http\Controllers\PageController).
    @var \App\Models\Page $page
    @var array $seo App\Support\Seo\PageSeo::for()
    @var list<array{type: string, data: array}> $blocks App\Support\Pages\PageBlocks::for()
    @var bool $isHomepage  the title is then only for screen readers (as when "show title" is off)
    @var bool $isPreview   a draft, shown to a logged-in admin
    @var string|null $editUrl
--}}
<x-site.page :seo="$seo" :title="$page->title" :preview="$isPreview" :edit-url="$editUrl" :hide-title="$isHomepage || ! $page->show_title">
    <x-site.blocks :blocks="$blocks" />
</x-site.page>
