{{--
    An entry's tags as badges, in their order and ESN colours.
    Props: tags (App\Models\CollectionTag), onDark (white outlines, for a dark blue background).
--}}
@props(['tags', 'onDark' => false])

@if ($tags->isNotEmpty())
    <ul {{ $attributes->class('flex flex-wrap gap-2') }} role="list" aria-label="Tags">
        @foreach ($tags as $tag)
            <li><x-site.badge :color="$onDark ? 'on-dark' : $tag->colour()">{{ $tag->name }}</x-site.badge></li>
        @endforeach
    </ul>
@endif
