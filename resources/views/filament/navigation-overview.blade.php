{{-- Settings → Navigation: the navigation as an indented tree (App\Support\Navigation\MenuTree, hidden links included). --}}
@if ($items === [])
    <p class="text-sm text-gray-500 dark:text-gray-400">Empty – add a link below, or turn on "Show in navigation" on a page.</p>
@else
    @include('filament.navigation-overview-items', ['items' => $items, 'nested' => false])
@endif
