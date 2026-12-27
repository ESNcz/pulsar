{{--
    App\Enums\EntryLayout::LogoBanner, after the partner page of the design: the image on white, title and tags on a
    dark blue band (the only ESN colour that takes white text). @var \App\Models\CollectionEntry $entry
--}}
<div class="bg-esn-dark-blue py-12 text-white md:py-16">
    <div class="site-container flex flex-col items-center gap-6 text-center">
        @if ($entry->image)
            <div class="flex size-56 items-center justify-center rounded-md bg-surface p-4 md:size-64">
                <x-site.img :src="$entry->image->url" :srcset="$entry->image->srcset()" :sizes="$entry->image->sizesForHeight(224)" :alt="$entry->image->alt ?: $entry->title" class="max-h-full w-auto max-w-full object-contain" />
            </div>
        @endif
        <h1 @class(['sr-only' => ! $entry->show_title, 'max-w-3xl font-display text-h1 font-semibold text-white'])>{{ $entry->title }}</h1>
        @if ($date = $entry->displayDate())
            <time datetime="{{ $entry->date?->toDateString() }}">{{ $date }}</time>
        @endif
        <x-site.tags :tags="$entry->tags" on-dark class="justify-center" />
    </div>
</div>
