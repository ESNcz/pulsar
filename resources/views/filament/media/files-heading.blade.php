{{-- "Files" title at the start of the media table's toolbar (same row as the search). --}}
<h2 class="flex items-center gap-1.5 text-sm font-semibold text-gray-950 dark:text-white">
    Files
    @include('filament.media.info', ['text' => 'Files in the open location – in Media Library, the files without a folder. Newest first; the search there looks through the whole library. Drag a file onto a folder to move it.'])
</h2>
