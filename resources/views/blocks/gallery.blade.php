{{--
    Images of the same height in a row that scrolls sideways (swiping and trackpads work without JavaScript).
    resources/js/site/gallery.js adds the arrows, dragging with the mouse and the large view; without it an image opens
    as a file. The large view: photo, its alternative text and small photos to jump to (made by the script when it opens).
    @var string|null $title
    @var list<array{url: string, srcset: ?string, sizes: string, alt: string, width: ?int, height: ?int, position: string}> $images
--}}
<section class="site-container" aria-label="{{ $title ?? 'Gallery' }}" data-gallery>
    <div class="flex items-end justify-between gap-6 not-has-[>:not([hidden])]:hidden">
        @if ($title)
            <x-site.section-heading :title="$title" class="min-w-0 break-words" />
        @endif
        <div class="mb-8 ml-auto flex gap-2" data-gallery-controls hidden>
            <x-site.icon-button icon="left" label="Previous images" data-gallery-back />
            <x-site.icon-button icon="right" label="Next images" data-gallery-forward />
        </div>
    </div>

    <ul class="group/track flex gap-4 overflow-x-auto [scrollbar-width:none] data-dragging:select-none [&::-webkit-scrollbar]:hidden" role="list" data-gallery-track>
        @foreach ($images as $image)
            <li class="shrink-0" data-gallery-item>
                {{-- The outline is drawn inside, as the row cuts off what is outside --}}
                <a href="{{ $image['url'] }}" class="block cursor-pointer rounded-md group-data-dragging/track:cursor-grabbing focus-visible:-outline-offset-4" aria-label="Open image {{ $loop->iteration }} of {{ count($images) }}{{ $image['alt'] !== '' ? ': '.$image['alt'] : '' }}" draggable="false">
                    <x-site.img
                        :src="$image['url']"
                        :srcset="$image['srcset']"
                        :sizes="$image['sizes']"
                        :alt="$image['alt']"
                        :width="$image['width']"
                        :height="$image['height']"
                        loading="lazy"
                        draggable="false"
                        class="h-60 w-auto max-w-[80vw] rounded-md bg-surface-muted object-cover sm:h-80 sm:max-w-2xl"
                        style="object-position: {{ $image['position'] }}"
                    />
                </a>
            </li>
        @endforeach
    </ul>

    <dialog class="size-full max-h-none max-w-none bg-surface text-black transition-opacity duration-200 starting:open:opacity-0" aria-label="{{ $title ?? 'Gallery' }}" data-gallery-dialog>
        <div class="relative flex h-full flex-col">
            <x-site.icon-button icon="close" label="Close" class="absolute top-2 right-2 shadow-card sm:top-4 sm:right-4" data-gallery-close />

            <div class="flex min-h-0 flex-1 touch-pan-y touch-pinch-zoom items-center justify-center p-2" data-gallery-stage>
                <img class="max-h-full max-w-full rounded-md object-contain transition-opacity duration-200 data-loading:opacity-0" alt="" draggable="false" data-gallery-image>
            </div>

            {{-- One bar of a fixed height, so the photo is as large as possible and does not jump. The arrows are in the bar on phones, over the sides of the photo on larger screens. --}}
            <div class="flex h-22 shrink-0 items-center gap-3 px-2 pb-2 sm:gap-8 sm:px-4">
                <x-site.icon-button icon="left" label="Previous image" class="sm:absolute sm:top-[calc(50%-2.75rem)] sm:left-4 sm:-translate-y-1/2 sm:shadow-card" data-gallery-previous />
                <div class="max-h-full min-w-0 flex-1 overflow-y-auto text-center text-small sm:text-left">
                    <p class="flex items-baseline justify-center gap-2 sm:justify-start">
                        @if ($title)
                            <span class="truncate font-bold">{{ $title }}</span>
                        @endif
                        <span class="shrink-0 text-muted" aria-live="polite" data-gallery-count></span>
                    </p>
                    {{-- Hidden from screen readers: they get the same text from the photo --}}
                    <p aria-hidden="true" data-gallery-text></p>
                </div>
                <x-site.icon-button icon="right" label="Next image" class="sm:absolute sm:top-[calc(50%-2.75rem)] sm:right-4 sm:-translate-y-1/2 sm:shadow-card" data-gallery-next />
                {{-- Phones have no room for them and swipe instead --}}
                <div class="hidden max-w-1/2 gap-2 overflow-x-auto p-1 [scrollbar-width:none] sm:flex [&::-webkit-scrollbar]:hidden" data-gallery-thumbs hidden></div>
            </div>
            <template data-gallery-thumb>
                <button type="button" class="shrink-0 rounded-sm opacity-50 transition-opacity hover:opacity-100 aria-[current=true]:opacity-100 aria-[current=true]:ring-2 aria-[current=true]:ring-primary aria-[current=true]:ring-offset-2">
                    <img class="h-12 w-16 rounded-sm bg-surface-muted object-cover" alt="" loading="lazy" draggable="false">
                </button>
            </template>
        </div>
    </dialog>
</section>
