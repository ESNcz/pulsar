{{--
    The blocks of a page or a collection entry, top to bottom.
    Props: blocks (App\Support\Pages\PageBlocks::for()), bannerOnTop (the first block is a banner that starts the page:
    it touches the site header and is the <h1>).
--}}
@props(['blocks', 'bannerOnTop' => false])

@if ($blocks !== [])
    <div {{ $attributes->class(['flex flex-col gap-12 pb-12 md:gap-16 md:pb-16', 'pt-12 md:pt-16' => ! $bannerOnTop]) }}>
        @foreach ($blocks as $block)
            @include('blocks.'.str_replace('_', '-', $block['type']), [...$block['data'], 'isHeading' => $bannerOnTop && $loop->first])
        @endforeach
    </div>
@endif
