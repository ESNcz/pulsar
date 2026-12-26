{{-- Where files are used, in a delete window (App\Support\MediaUsage). Only spans: Filament puts it inside a <p> or <label>.
     $places: list<array{title: string, type: string, url: string}>, $isMany: several files --}}
<span class="block">Used in {{ count($places) === 1 ? '1 place' : count($places).' places' }} (links open in a new tab):</span>
<span role="list" class="my-3 block max-h-60 space-y-1 overflow-y-auto text-start">
    @foreach ($places as $place)
        <span role="listitem" class="block">
            <a
                href="{{ $place['url'] }}"
                target="_blank"
                rel="noopener"
                class="font-medium text-primary-600 underline hover:text-primary-500 dark:text-primary-400 dark:hover:text-primary-300"
            >{{ $place['title'] }}</a>
            <span class="text-gray-500 dark:text-gray-400">– {{ $place['type'] }}</span>
        </span>
    @endforeach
</span>
<span class="block">{{ $isMany ? 'They' : 'It' }} will disappear from there and cannot be restored.</span>
