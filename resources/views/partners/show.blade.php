{{--
    A partner's page (App\Http\Controllers\PartnerController) in the page frame, after the event page of the design
    (style 3): logo on the left, categories and links on the right, description below.
    @var \App\Models\Partner $partner
    @var array $seo App\Support\Seo\PageSeo::forPartner()
    @var bool $isPreview a draft, shown to a logged-in admin
    @var string|null $editUrl
--}}
@php($links = collect($partner->links ?? [])->filter(fn (array $link): bool => filled($link['url'] ?? null))->values())

<x-site.page :seo="$seo" :title="$partner->name" :preview="$isPreview" :edit-url="$editUrl" class="pb-12 md:pb-16">
    <div class="site-container">
        <div class="mt-10 grid gap-8 md:grid-cols-2 md:items-center md:gap-12">
            <div class="flex aspect-[3/2] items-center justify-center rounded-md border border-line bg-surface p-8">
                @if ($partner->logo)
                    <img src="{{ $partner->logo->url }}" alt="{{ $partner->name }}" class="max-h-full w-auto max-w-full object-contain">
                @else
                    <span class="font-display text-h3 font-semibold">{{ $partner->name }}</span>
                @endif
            </div>

            <div class="flex flex-col items-start gap-6">
                @if ($partner->categories->isNotEmpty())
                    <ul class="flex flex-wrap gap-2" role="list" aria-label="Categories">
                        @foreach ($partner->categories->sortBy('sort') as $category)
                            <li><x-site.badge :color="$category->colour()">{{ $category->name }}</x-site.badge></li>
                        @endforeach
                    </ul>
                @endif

                @if ($links->isNotEmpty())
                    <div class="flex flex-wrap items-center gap-4">
                        @foreach ($links as $link)
                            <x-site.button
                                :href="$link['url']"
                                :variant="$loop->first ? 'solid' : 'outline'"
                                :arrow="$loop->first"
                                target="_blank"
                                rel="noopener"
                            >{{ filled($link['label'] ?? null) ? $link['label'] : 'Website' }}</x-site.button>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        @if (filled($html = \App\Support\Pages\PageBlocks::html($partner->description)))
            <div class="prose-site mt-12">{!! $html !!}</div>
        @endif
    </div>
</x-site.page>
