@php
    /** @var \App\Filament\Resources\Media\Pages\ListMedia $livewire */
    $livewire = $getLivewire();
    $currentFolder = $livewire->currentFolder();
    $folders = $currentFolder ? collect() : $livewire->folderCards();

    $cardClasses = 'group flex items-center gap-3 rounded-xl bg-white p-3 shadow-sm ring-1 ring-gray-950/5 transition hover:ring-primary-500 dark:bg-gray-900 dark:ring-white/10';
    $dropClasses = "ring-2 ring-primary-500 bg-primary-50 dark:bg-primary-500/10";
@endphp

{{--
    Drag and drop: drag a file onto a folder card (or onto "Media Library"
    inside a folder). If the dragged file is selected, every selected file moves.
--}}
<section
    x-data="{
        dragged: [],
        grab(event) {
            // Rows are not draggable by default (Curator's overlay covers the image).
            const row = event.target.closest('.fi-ta-record')
            if (row && ! event.target.closest('input, button, a')) { row.draggable = true }
        },
        pick(event) {
            const row = event.target.closest('.fi-ta-record')
            const checkbox = row?.querySelector('.fi-ta-record-checkbox')
            if (! checkbox) { this.dragged = []; return }
            this.dragged = checkbox.checked
                ? [...document.querySelectorAll('.fi-ta-record-checkbox:checked')].map((box) => box.value)
                : [checkbox.value]
            event.dataTransfer.effectAllowed = 'move'
            event.dataTransfer.setData('text/plain', this.dragged.join(','))
        },
        drop(folderId) {
            if (this.dragged.length) { $wire.moveToFolder(this.dragged, folderId) }
            this.dragged = []
        },
    }"
    x-on:pointerdown.document="grab($event)"
    x-on:dragstart.document="pick($event)"
    x-on:dragend.document="dragged = []"
    class="flex flex-col gap-3"
>
    @if ($currentFolder)
        <div
            x-data="{ over: false }"
            x-on:dragover.prevent="over = true"
            x-on:dragleave="over = false"
            x-on:drop.prevent="over = false; drop(null)"
            x-bind:class="over && @js($dropClasses)"
            class="{{ $cardClasses }} sm:max-w-xs"
        >
            <a href="{{ $livewire::getUrl() }}" class="flex min-w-0 flex-1 items-center gap-3">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-500 dark:bg-white/5 dark:text-gray-400">
                    <x-filament::icon icon="heroicon-m-arrow-uturn-left" class="size-5" />
                </span>
                <span class="min-w-0">
                    <span class="block text-sm font-medium text-gray-950 dark:text-white">Media Library</span>
                    <span class="block text-xs text-gray-500 dark:text-gray-400">Back · drop files here to take them out of the folder</span>
                </span>
            </a>
        </div>
    @elseif ($folders->isNotEmpty())
        <h2 class="flex items-center gap-1.5 text-sm font-semibold text-gray-500 dark:text-gray-400">
            Folders ({{ $folders->count() }})
            @include('filament.media.info', ['text' => 'Folders sort the library; open one to see its files. Drag a file onto a folder to move it (select several to move them together). Hover a folder to rename or delete it. Folders never change an image\'s URL.'])
        </h2>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($folders as $folder)
                <div
                    wire:key="media-folder-{{ $folder->id }}"
                    x-data="{ over: false }"
                    x-on:dragover.prevent="over = true"
                    x-on:dragleave="over = false"
                    x-on:drop.prevent="over = false; drop({{ $folder->id }})"
                    x-bind:class="over && @js($dropClasses)"
                    class="{{ $cardClasses }}"
                >
                    <a href="{{ $livewire::getUrl(['folder' => $folder->id]) }}" class="flex min-w-0 flex-1 items-center gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-primary-600 dark:bg-primary-500/10 dark:text-primary-400">
                            <x-filament::icon icon="heroicon-s-folder" class="size-6" />
                        </span>
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-medium text-gray-950 dark:text-white">{{ $folder->name }}</span>
                            <span class="block text-xs text-gray-500 dark:text-gray-400">
                                {{ $folder->files_count }} {{ str('file')->plural($folder->files_count) }}
                            </span>
                        </span>
                    </a>

                    <div class="flex shrink-0 opacity-100 transition sm:opacity-0 sm:group-hover:opacity-100 sm:group-focus-within:opacity-100">
                        {{ ($livewire->renameFolderAction)(['folder' => $folder->id]) }}
                        {{ ($livewire->deleteFolderAction)(['folder' => $folder->id]) }}
                    </div>
                </div>
            @endforeach
        </div>
    @endif

</section>
