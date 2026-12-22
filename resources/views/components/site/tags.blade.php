{{--
    An entry's tags as badges, in their order and ESN colours.
    Props: tags (App\Models\CollectionTag).
--}}
@props(['tags'])

@if ($tags->isNotEmpty())
    <ul {{ $attributes->class('flex flex-wrap gap-2') }} role="list" aria-label="Tags">
        @foreach ($tags as $tag)
            <li><x-site.badge :color="$tag->colour()">{{ $tag->name }}</x-site.badge></li>
        @endforeach
    </ul>
@endif
