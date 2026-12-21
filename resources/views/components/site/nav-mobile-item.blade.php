{{-- A link in the mobile navigation. Children are listed under it; the third level and deeper along a guide line. --}}
@props(['item', 'current', 'depth' => 0])

@php($here = rtrim($item->url, '/') === rtrim($current, '/'))

<li @class(['border-b border-line' => $depth === 0])>
    <a
        href="{{ $item->url }}"
        @if ($item->newTab) target="_blank" rel="noopener" @endif
        @if ($here) aria-current="page" @endif
        @class([
            'flex items-center rounded-sm px-2',
            'min-h-12 font-display text-h4 font-semibold' => $depth === 0,
            'min-h-11 text-base' => $depth === 1,
            'min-h-11 text-small' => $depth > 1,
            'text-primary font-bold' => $here && $depth > 0,
            'text-primary' => $here,
            'text-black' => ! $here && $depth < 2,
            'text-muted' => ! $here && $depth > 1,
        ])
    >
        @if ($here)
            <span class="mr-2 h-5 w-1 rounded-full bg-esn-cyan" aria-hidden="true"></span>
        @endif
        {{ $item->label }}
    </a>

    @if ($item->children !== [])
        <ul @class([
            'pb-3 pl-4' => $depth === 0,
            'mb-1 ml-4 border-l-2 border-line pl-2' => $depth > 0,
        ])>
            @foreach ($item->children as $child)
                <x-site.nav-mobile-item :item="$child" :current="$current" :depth="$depth + 1" />
            @endforeach
        </ul>
    @endif
</li>
