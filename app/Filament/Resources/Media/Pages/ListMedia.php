<?php

namespace App\Filament\Resources\Media\Pages;

use App\Models\Media;
use App\Models\MediaFolder;
use App\Support\MediaUsage;
use Awcodes\Curator\Actions\MultiUploadAction;
use Awcodes\Curator\Resources\Media\Pages\ListMedia as CuratorListMedia;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rules\Unique;
use Livewire\Attributes\Url;

/**
 * Media library laid out like Strapi 5's: folder cards on top, then the files
 * of the current location. Home lists files without a folder (a search there
 * covers the whole library); opening a folder (?folder=ID) lists its files.
 */
class ListMedia extends CuratorListMedia
{
    #[Url]
    public ?int $folder = null;

    /** Highest media ID before an upload, to file new uploads into the open folder. */
    private int $lastIdBeforeUpload = 0;

    private ?MediaFolder $resolvedFolder = null;

    public function getTitle(): string
    {
        return $this->currentFolder()->name ?? 'Media Library';
    }

    /**
     * @return array<string, string>
     */
    public function getBreadcrumbs(): array
    {
        return $this->currentFolder() instanceof MediaFolder
            ? [static::getUrl() => 'Media Library', '' => $this->currentFolder()->name]
            : [];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.media.folders')
                ->visible(fn (): bool => blank($this->tableSearch)),
            EmbeddedTable::make(),
        ]);
    }

    public function table(Table $table): Table
    {
        return parent::table($table)->modifyQueryUsing(fn (Builder $query): Builder => match (true) {
            $this->currentFolder() instanceof MediaFolder => $query->where('folder', $this->currentFolder()->name),
            filled($this->tableSearch) => $query,
            default => $query->whereNull('folder'),
        });
    }

    /**
     * Folders with their file counts, for the cards.
     *
     * @return Collection<int, MediaFolder>
     */
    public function folderCards(): Collection
    {
        $counts = Media::query()->whereNotNull('folder')->groupBy('folder')->selectRaw('folder, count(*) as aggregate')->pluck('aggregate', 'folder');

        return MediaFolder::query()->orderBy('name')->get()
            ->each(fn (MediaFolder $folder) => $folder->setAttribute('files_count', (int) ($counts[$folder->name] ?? 0)));
    }

    public function getHeaderActions(): array
    {
        $parentActions = collect(parent::getHeaderActions())->keyBy(fn (Action $action): ?string => $action->getName());

        return [
            $parentActions['toggle-table-view'],
            ActionGroup::make([
                $this->newFolderAction(),
                MultiUploadAction::make()
                    ->label('File upload')
                    ->icon(Heroicon::ArrowUpTray)
                    ->before(fn () => $this->lastIdBeforeUpload = (int) Media::query()->max('id'))
                    ->after(fn () => $this->fileNewUploadsIntoCurrentFolder()),
            ])
                ->label('New')
                ->icon(Heroicon::Plus)
                ->button(),
        ];
    }

    public function newFolderAction(): Action
    {
        return Action::make('newFolder')
            ->label('New folder')
            ->icon(Heroicon::FolderPlus)
            ->modalHeading('New folder in Media Library')
            ->modalWidth('md')
            ->modalSubmitActionLabel('Create folder')
            ->schema([$this->folderNameField()])
            ->action(fn (array $data) => MediaFolder::query()->create(['name' => $data['name']]))
            ->successNotificationTitle('Folder created');
    }

    public function renameFolderAction(): Action
    {
        return Action::make('renameFolder')
            ->label('Rename folder')
            ->icon(Heroicon::PencilSquare)
            ->iconButton()
            ->color('gray')
            ->modalWidth('md')
            ->modalSubmitActionLabel('Save')
            ->fillForm(fn (array $arguments): array => ['name' => MediaFolder::query()->find($arguments['folder'] ?? null)?->name])
            ->schema(fn (array $arguments): array => [$this->folderNameField($arguments['folder'] ?? null)])
            ->action(fn (array $arguments, array $data) => MediaFolder::query()->findOrFail($arguments['folder'] ?? null)->rename($data['name']))
            ->successNotificationTitle('Folder renamed');
    }

    public function deleteFolderAction(): Action
    {
        return Action::make('deleteFolder')
            ->label('Delete folder')
            ->icon(Heroicon::Trash)
            ->iconButton()
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments): string => 'Delete folder "'.MediaFolder::query()->find($arguments['folder'] ?? null)?->name.'"?')
            ->modalDescription(null)
            ->schema(fn (array $arguments): array => $this->filesInFolder($arguments['folder'] ?? null) === 0 ? [] : [
                Radio::make('files')
                    ->label(fn (): string => 'What should happen to its '.$this->filesInFolder($arguments['folder'] ?? null).' file(s)?')
                    ->options([
                        'keep' => 'Move them to Media Library',
                        'delete' => 'Delete them too',
                    ])
                    ->descriptions([
                        'keep' => 'Only the folder disappears. Pages using the files keep working.',
                        'delete' => $this->folderUsage($arguments['folder'] ?? null) ?? 'Not used on the website. Deleted files cannot be restored.',
                    ])
                    ->default('keep')
                    ->required(),
            ])
            ->action(function (array $arguments, array $data): void {
                $folder = MediaFolder::query()->findOrFail($arguments['folder'] ?? null);

                ($data['files'] ?? 'keep') === 'delete' ? $folder->deleteWithItems() : $folder->deleteKeepingItems();
            })
            ->successNotificationTitle('Folder deleted');
    }

    /**
     * Drag and drop: moves files (by ID) into a folder, or out of any folder with null.
     *
     * @param  array<int, int|string>  $mediaIds
     */
    public function moveToFolder(array $mediaIds, ?int $folderId): void
    {
        $folder = $folderId === null ? null : MediaFolder::query()->findOrFail($folderId);

        $moved = Media::query()
            ->whereKey(array_map(intval(...), $mediaIds))
            ->update(['folder' => $folder?->name]);

        $this->deselectAllTableRecords();

        Notification::make()
            ->success()
            ->title($moved.' '.str('file')->plural($moved).' moved to '.($folder->name ?? 'Media Library'))
            ->send();
    }

    private function folderUsage(mixed $folderId): ?string
    {
        $name = MediaFolder::query()->whereKey($folderId)->value('name');

        return $name === null ? null : app(MediaUsage::class)->warning(Media::query()->where('folder', $name)->get()->toBase());
    }

    private function filesInFolder(mixed $folderId): int
    {
        $name = MediaFolder::query()->whereKey($folderId)->value('name');

        return $name === null ? 0 : Media::query()->where('folder', $name)->count();
    }

    private function folderNameField(?int $ignoreId = null): TextInput
    {
        return TextInput::make('name')
            ->label('Folder name')
            ->hintIcon(Heroicon::InformationCircle, tooltip: 'Folders only sort the library. Renaming or moving never changes an image\'s URL.')
            ->required()
            ->maxLength(Media::FOLDER_MAX_LENGTH)
            ->dehydrateStateUsing(fn (?string $state): ?string => Media::normalizeFolder($state))
            ->unique(MediaFolder::class, 'name', modifyRuleUsing: fn (Unique $rule): Unique => $rule->ignore($ignoreId))
            ->validationMessages(['unique' => 'A folder with this name already exists.']);
    }

    private function fileNewUploadsIntoCurrentFolder(): void
    {
        if ($this->currentFolder() instanceof MediaFolder) {
            Media::query()
                ->where('id', '>', $this->lastIdBeforeUpload)
                ->whereNull('folder')
                ->update(['folder' => $this->currentFolder()->name]);
        }
    }

    public function currentFolder(): ?MediaFolder
    {
        if ($this->folder !== null && $this->resolvedFolder?->id !== $this->folder) {
            $this->resolvedFolder = MediaFolder::query()->find($this->folder);
        }

        return $this->folder === null ? null : $this->resolvedFolder;
    }
}
