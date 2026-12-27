{{--
    An editor's own HTML. The <style> applies only to the element it stands in (@scope); contain-layout and isolate keep
    fixed and stacked elements from covering the rest of the page.
    @var string $html sanitised HTML (App\Support\Pages\PageBlocks)
    @var ?string $css scoped and checked CSS (App\Support\Pages\CustomCss)
--}}
<div class="site-container">
    <div class="prose-site isolate max-w-none contain-layout">
        {!! $html !!}
        @if ($css)
            <style>{!! $css !!}</style>
        @endif
    </div>
</div>
