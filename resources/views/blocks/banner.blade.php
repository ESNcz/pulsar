{{--
    One slide: a still banner. Several: side by side in a track that snaps to one slide, so swiping works
    without JavaScript; resources/js/site/slideshow.js moves it on by itself and shows the dots and the pause button.
    @var list<array{title: string, text: ?string, link: ?string, image: ?array{url: string, srcset: ?string, alt: string, position: string}}> $slides
    @var int $seconds
    @var bool $isHeading the first title is the page's <h1> (x-site.blocks)
--}}
@php($count = count($slides))

<div
    class="relative bg-esn-dark-blue"
    @if ($count > 1) role="region" aria-roledescription="carousel" aria-label="Highlights" data-slideshow="{{ $seconds }}" @endif
>
    <div class="flex snap-x snap-mandatory overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" data-slideshow-track>
        @foreach ($slides as $slide)
            <div class="w-full shrink-0 snap-start" @if ($count > 1) role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} of {{ $count }}" @endif data-slide>
                <x-site.hero
                    class="h-full"
                    :title="$slide['title']"
                    :heading="$isHeading && $loop->first ? 'h1' : 'h2'"
                    :href="$slide['link']"
                    :image="$slide['image']['url'] ?? null"
                    :image-srcset="$slide['image']['srcset'] ?? null"
                    :image-alt="$slide['image']['alt'] ?? ''"
                    :image-position="$slide['image']['position'] ?? '50% 50%'"
                    :lazy="! $loop->first"
                >
                    @if ($slide['text'])
                        <p class="whitespace-pre-line">{{ $slide['text'] }}</p>
                    @endif
                </x-site.hero>
            </div>
        @endforeach
    </div>

    @if ($count > 1)
        {{-- On the blue: on phones under the photo, from 1024px over the bottom of the slide --}}
        <div class="pointer-events-none lg:absolute lg:inset-x-0 lg:bottom-6" data-slideshow-controls hidden>
            <div class="site-container flex items-center py-3 lg:py-0">
                <div class="pointer-events-auto -ml-2 flex items-center text-white">
                    @foreach ($slides as $slide)
                        <button type="button" class="group/dot flex size-8 items-center justify-center" aria-label="Slide {{ $loop->iteration }}: {{ $slide['title'] }}" data-slideshow-dot>
                            <span class="size-3 rounded-full border-2 border-white transition-colors group-hover/dot:bg-white/60 group-aria-[current=true]/dot:bg-white"></span>
                        </button>
                    @endforeach
                    <button type="button" class="group/pause ml-2 flex size-8 items-center justify-center" aria-label="Pause the slideshow" data-slideshow-pause>
                        <svg class="size-5 group-data-paused/pause:hidden" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5.75 4a.75.75 0 0 0-.75.75v10.5c0 .41.34.75.75.75h1.5a.75.75 0 0 0 .75-.75V4.75A.75.75 0 0 0 7.25 4h-1.5Zm7 0a.75.75 0 0 0-.75.75v10.5c0 .41.34.75.75.75h1.5a.75.75 0 0 0 .75-.75V4.75a.75.75 0 0 0-.75-.75h-1.5Z"/></svg>
                        <svg class="hidden size-5 group-data-paused/pause:block" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6.3 3.5A1.5 1.5 0 0 0 4 4.77v10.46a1.5 1.5 0 0 0 2.3 1.27l8.37-5.23a1.5 1.5 0 0 0 0-2.54L6.3 3.5Z"/></svg>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
