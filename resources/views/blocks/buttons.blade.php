{{--
    Links as buttons. Other sites open in a new tab.
    @var list<array{label: string, url: string, type: string}> $buttons
--}}
<div class="site-container site-buttons flex flex-wrap items-center gap-4">
    @foreach ($buttons as $button)
        @php($external = preg_match('#^https?://#i', $button['url']) === 1)
        <x-site.button
            :href="$button['url']"
            :variant="$button['type']"
            :arrow="$button['type'] === 'solid'"
            :target="$external ? '_blank' : null"
            :rel="$external ? 'noopener' : null"
        >{{ $button['label'] }}</x-site.button>
    @endforeach
</div>
