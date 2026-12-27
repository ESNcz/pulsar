{{--
    Links as buttons.
    @var list<array{label: string, url: string, type: string}> $buttons
--}}
<div class="site-container site-buttons flex flex-wrap items-center gap-4">
    <x-site.buttons :buttons="$buttons" />
</div>
