{{--
    Site header: ESN colour stripe, logo (home link) and the navigation. Desktop (lg+): links in a row, children in a
    dropdown (opens on hover, or with the arrow button for keyboard and touch). Smaller screens: a "Menu" button
    opens the whole navigation below the bar. Behaviour: resources/js/site/navigation.js.
    @var list<\App\Support\Navigation\MenuItem> $menu
--}}
@props(['menu', 'organisation'])

@php($current = url()->current())

<header class="sticky top-0 z-40 bg-surface transition-shadow data-scrolled:shadow-header" data-site-header>
    <div class="esn-stripe"></div>

    <div class="site-container flex h-header items-center justify-between gap-6">
        <a href="{{ url('/') }}" class="shrink-0 rounded-sm" aria-label="{{ $organisation['name'] }} – home">
            <x-site.logo :organisation="$organisation" class="h-12 sm:h-14" />
        </a>

        @if ($menu !== [])
            {{-- Desktop --}}
            <nav aria-label="Main" class="hidden lg:block">
                <ul class="flex items-center gap-1">
                    @foreach ($menu as $item)
                        @php($active = $item->isActive($current))
                        <li class="group/item relative" @if ($item->children !== []) data-dropdown @endif>
                            {{-- Link and arrow button form one item: shared hover background and active bar --}}
                            <div @class([
                                'relative flex items-center rounded-sm transition-colors hover:bg-surface-muted group-data-open/item:bg-surface-muted',
                                'after:absolute after:inset-x-3 after:-bottom-0.5 after:h-0.5 after:rounded-full after:bg-esn-cyan' => $active,
                            ])>
                                <a
                                    href="{{ $item->url }}"
                                    @if ($item->newTab) target="_blank" rel="noopener" @endif
                                    @if (rtrim($item->url, '/') === rtrim($current, '/')) aria-current="page" @endif
                                    @class([
                                        'rounded-sm py-2 text-base font-bold whitespace-nowrap',
                                        'text-primary' => $active,
                                        'text-black' => ! $active,
                                        'pr-1 pl-3' => $item->children !== [],
                                        'px-3' => $item->children === [],
                                    ])
                                >{{ $item->label }}</a>

                                @if ($item->children !== [])
                                    <button
                                        type="button"
                                        @class([
                                            'grid h-10 w-8 place-items-center rounded-sm',
                                            'text-primary' => $active,
                                            'text-muted' => ! $active,
                                        ])
                                        aria-expanded="false"
                                        aria-controls="nav-{{ $item->link->id ?? $loop->index }}"
                                        data-dropdown-toggle
                                    >
                                        <span class="sr-only">Show pages under {{ $item->label }}</span>
                                        <svg class="size-4 transition-transform group-data-open/item:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.06l3.71-3.83a.75.75 0 1 1 1.08 1.04l-4.25 4.39a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd"/></svg>
                                    </button>
                                @endif
                            </div>

                            @if ($item->children !== [])
                                {{-- pt-2 keeps the hover area continuous between the link and the panel; the last two
                                     items open to the left so the panel stays inside the page --}}
                                <div
                                    id="nav-{{ $item->link->id ?? $loop->index }}"
                                    @class([
                                        'invisible absolute top-full z-10 min-w-60 pt-2 opacity-0 transition group-hover/item:visible group-hover/item:opacity-100 group-data-open/item:visible group-data-open/item:opacity-100',
                                        'right-0' => $loop->remaining < 2,
                                        'left-0' => $loop->remaining >= 2,
                                    ])
                                >
                                    <ul class="rounded-md border border-line bg-surface p-2 shadow-card-hover">
                                        @foreach ($item->children as $child)
                                            <x-site.nav-dropdown-item :item="$child" :current="$current" />
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </nav>

            {{-- Mobile --}}
            <button
                type="button"
                class="inline-flex min-h-11 items-center gap-2 rounded-sm px-3 font-bold text-black hover:bg-surface-muted lg:hidden"
                aria-expanded="false"
                aria-controls="site-mobile-nav"
                data-mobile-nav-toggle
            >
                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path d="M4 7h16M4 12h16M4 17h16" data-icon-open />
                    <path d="M6 6l12 12M18 6L6 18" data-icon-close hidden />
                </svg>
                Menu
            </button>
        @endif
    </div>

    @if ($menu !== [])
        <nav id="site-mobile-nav" aria-label="Main" class="max-h-[calc(100dvh-var(--spacing-header))] overflow-y-auto border-t border-line bg-surface lg:hidden" hidden>
            <ul class="site-container py-4">
                @foreach ($menu as $item)
                    <x-site.nav-mobile-item :item="$item" :current="$current" />
                @endforeach
            </ul>
        </nav>
    @endif
</header>
