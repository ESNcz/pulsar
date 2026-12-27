{{--
    A page for visitors: its blocks in the page frame (App\Http\Controllers\PageController).
    @var \App\Models\Page $page
    @var array $seo App\Support\Seo\PageSeo::for()
    @var list<array{type: string, data: array}> $blocks App\Support\Pages\PageBlocks::for()
    @var bool $isHomepage  the title is then only for screen readers (as when "show title" is off)
    @var bool $isPreview   a draft, shown to a logged-in admin
    @var string|null $editUrl
--}}
@php
    $hideTitle = $isHomepage || ! $page->show_title;
    // A banner that starts a page without a visible title brings the <h1> itself.
    $bannerOnTop = $hideTitle && ($blocks[0]['type'] ?? null) === \App\Filament\Blocks\BannerBlock::NAME;
@endphp

<x-site.page :seo="$seo" :title="$bannerOnTop ? null : $page->title" :preview="$isPreview" :edit-url="$editUrl" :hide-title="$hideTitle">
    <x-site.blocks :blocks="$blocks" :banner-on-top="$bannerOnTop" />
</x-site.page>
