{{--
    Text next to an image; on phones the image comes first. With only one of them, it is shown alone.
    @var array{url: string, alt: string, width: ?int, height: ?int}|null $image
    @var string|null $body sanitised HTML
    @var string $position left | right
--}}
<div class="site-container">
    <div @class(['grid items-center gap-8 md:grid-cols-2 md:gap-12' => $image && $body])>
        @if ($image)
            <img
                src="{{ $image['url'] }}"
                alt="{{ $image['alt'] }}"
                @if ($image['width']) width="{{ $image['width'] }}" @endif
                @if ($image['height']) height="{{ $image['height'] }}" @endif
                loading="lazy"
                @class(['h-auto w-full rounded-md bg-surface-muted', 'md:order-last' => $body && $position === 'right', 'max-w-3xl' => ! $body])
            >
        @endif
        @if ($body)
            <div class="prose-site">{!! $body !!}</div>
        @endif
    </div>
</div>
