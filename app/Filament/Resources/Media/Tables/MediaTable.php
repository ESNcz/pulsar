<?php

namespace App\Filament\Resources\Media\Tables;

use App\Filament\Resources\Media\Schemas\MediaForm;
use App\Models\Media;
use Awcodes\Curator\Components\Tables\CuratorColumn;
use Awcodes\Curator\Facades\Curator;
use Awcodes\Curator\Resources\Media\Tables\MediaTable as CuratorMediaTable;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\View;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

/**
 * Curator's media table plus folders: a column, search and a bulk "Move to
 * folder" action (the folder tabs are on ListMedia).
 */
class MediaTable extends CuratorMediaTable
{
    public static function configure(Table $table): Table
    {
        return parent::configure($table)
            ->searchable(['name', 'title', 'caption', 'description', 'folder'])
            ->toolbarActions([
                BulkAction::make('moveToFolder')
                    ->label('Move to folder')
                    ->icon(Heroicon::Folder)
                    ->modalHeading('Move elements to')
                    ->modalWidth('md')
                    ->schema([MediaForm::getFolderField()])
                    ->action(fn (Collection $records, array $data) => Media::query()
                        ->whereKey($records->modelKeys())
                        ->update(['folder' => $data['folder'] ?? null]))
                    ->deselectRecordsAfterCompletion()
                    ->successNotificationTitle('Moved'),
                // Same as Curator's: checks each record against the policy.
                Curator::configureDeleteAction(DeleteBulkAction::make()->authorizeIndividualRecords()),
            ]);
    }

    /**
     * Grid cards only. Curator adds hidden sortable columns here, which make
     * Filament show an extra "Sort by" row; the grid stays newest first (list
     * view keeps sortable column headers).
     */
    public static function getDefaultGridTableColumns(): array
    {
        return [View::make('curator::components.tables.grid-column')];
    }

    /**
     * List view: what an editor needs, no storage details (disk, directory) and
     * no folder (the page already shows which folder is open). Newest first,
     * like the grid.
     */
    public static function getDefaultTableColumns(): array
    {
        return [
            CuratorColumn::make('url')
                ->label('Preview')
                ->imageSize(40),
            TextColumn::make('name')
                ->label('Name')
                ->description(fn (Media $record): ?string => $record->title !== $record->name ? $record->title : null),
            TextColumn::make('ext')
                ->label('Type')
                ->formatStateUsing(fn (string $state): string => strtoupper($state)),
            TextColumn::make('size')
                ->label('Size')
                ->formatStateUsing(fn (Media $record): string => Curator::sizeForHumans($record->size)),
            TextColumn::make('dimensions')
                ->label('Dimensions')
                ->getStateUsing(fn (Media $record): ?string => $record->width ? "{$record->width} × {$record->height}" : null),
            TextColumn::make('created_at')
                ->label('Uploaded')
                ->date('j M Y'),
        ];
    }
}
