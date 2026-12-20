{{-- One level of the navigation overview; includes itself for the children. --}}
<ul @class(['space-y-1', 'mt-1 ms-2 border-s border-gray-200 ps-3 dark:border-white/10' => $nested])>
    @foreach ($items as $item)
        <li>
            <div class="text-sm">
                @if ($item->link->page)
                    <a href="{{ \App\Filament\Resources\Pages\PageResource::getUrl('edit', ['record' => $item->link->page]) }}"
                       @class(['font-medium hover:underline', 'text-primary-600 dark:text-primary-400' => $item->isVisible(), 'text-gray-400 line-through dark:text-gray-500' => ! $item->isVisible()])>{{ $item->label }}</a>
                @else
                    <span class="font-medium text-gray-950 dark:text-white">{{ $item->label }}</span>
                @endif
                <span class="text-gray-500 dark:text-gray-400">
                    · {{ $item->link->page ? ($item->isVisible() ? $item->url : 'draft – hidden from visitors') : $item->url }}
                    @if ($item->newTab) · new tab @endif
                    · order {{ $item->order }}
                </span>
            </div>
            @if ($item->children !== [])
                @include('filament.navigation-overview-items', ['items' => $item->children, 'nested' => true])
            @endif
        </li>
    @endforeach
</ul>
