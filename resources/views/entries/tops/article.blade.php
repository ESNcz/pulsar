{{-- App\Enums\EntryLayout::Article, after the news page of the design: a large centred title, the date below. @var \App\Models\CollectionEntry $entry --}}
<header class="site-container flex flex-col items-center gap-6 pt-16 text-center md:pt-24">
    <h1 @class(['sr-only' => ! $entry->show_title, 'max-w-4xl font-display text-display font-bold text-primary'])>{{ $entry->title }}</h1>
    @if ($entry->displayDate())
        <time datetime="{{ $entry->date?->toDateString() }}" class="text-lead text-primary">{{ $entry->date?->format('l, j F Y') }}</time>
    @endif
</header>
