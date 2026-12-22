{{--
    The blocks of a page or a collection entry, top to bottom.
    Props: blocks (App\Support\Pages\PageBlocks::for()).
--}}
@props(['blocks'])

@if ($blocks !== [])
    <div {{ $attributes->class('flex flex-col gap-12 py-12 md:gap-16 md:py-16') }}>
        @foreach ($blocks as $block)
            @include('blocks.'.str_replace('_', '-', $block['type']), $block['data'])
        @endforeach
    </div>
@endif
