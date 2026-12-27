{{--
    @var string $title
    @var string|null $text
    @var list<array{label: string, url: string, type: string}> $buttons
    @var array{url: string, alt: string, position: string}|null $image
    @var bool $isHeading it is the page's <h1> (x-site.blocks)
--}}
<x-site.hero
    :title="$title"
    :heading="$isHeading ? 'h1' : 'h2'"
    :image="$image['url'] ?? null"
    :image-alt="$image['alt'] ?? ''"
    :image-position="$image['position'] ?? '50% 50%'"
>
    @if ($text)
        <p class="whitespace-pre-line">{{ $text }}</p>
    @endif
    @if ($buttons !== [])
        <x-slot:actions>
            <x-site.buttons :buttons="$buttons" tone="inverse" />
        </x-slot:actions>
    @endif
</x-site.hero>
