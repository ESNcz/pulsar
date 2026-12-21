{{-- A link in a desktop dropdown. Its children (third level and deeper) are listed below it, indented along a guide line. --}}
@props(['item', 'current', 'depth' => 0])

@php($here = rtrim($item->url, '/') === rtrim($current, '/'))

<li>
    <a
        href="{{ $item->url }}"
        @if ($item->newTab) target="_blank" rel="noopener" @endif
        @if ($here) aria-current="page" @endif
        @class([
            'block rounded-sm px-3 py-2 transition-colors hover:bg-surface-muted',
            'text-base' => $depth === 0,
            'text-small' => $depth > 0,
            'font-bold text-primary bg-esn-cyan-tint' => $here,
            'text-black' => ! $here && $depth === 0,
            'text-muted hover:text-black' => ! $here && $depth > 0,
        ])
    >{{ $item->label }}</a>

    @if ($item->children !== [])
        <ul class="mb-1 ml-3 border-l-2 border-line pl-2">
            @foreach ($item->children as $child)
                <x-site.nav-dropdown-item :item="$child" :current="$current" :depth="$depth + 1" />
            @endforeach
        </ul>
    @endif
</li>
