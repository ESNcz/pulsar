{{--
    @var array{url: string, alt: string, width: ?int, height: ?int} $image
    @var string|null $caption
    @var string|null $link
    @var string $width content | full
--}}
@php($external = $link !== null && preg_match('#^https?://#i', $link) && ! str_starts_with($link, rtrim(url('/'), '/')))

<div class="site-container">
    <figure @class(['max-w-3xl' => $width === 'content'])>
        @if ($link)
            <a href="{{ $link }}" @if ($external) target="_blank" rel="noopener" @endif class="block">
        @endif
        <img
            src="{{ $image['url'] }}"
            alt="{{ $image['alt'] }}"
            @if ($image['width']) width="{{ $image['width'] }}" @endif
            @if ($image['height']) height="{{ $image['height'] }}" @endif
            loading="lazy"
            class="h-auto w-full rounded-md bg-surface-muted"
        >
        @if ($link)
            </a>
        @endif
        @if ($caption)
            <figcaption class="mt-3 text-small text-muted">{{ $caption }}</figcaption>
        @endif
    </figure>
</div>
