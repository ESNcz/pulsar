<?php

namespace App\Filament\Resources\CollectionEntries\Tables;

use App\Enums\CollectionOrder;
use App\Enums\PageStatus;
use App\Filament\Resources\CollectionEntries\CollectionEntryResource;
use App\Filament\Resources\CollectionEntries\Pages\ListEntries;
use App\Models\CollectionEntry;
use Awcodes\Curator\Components\Tables\CuratorColumn;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EntriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                CuratorColumn::make('image')
                    ->label('Image')
                    ->size(40),
                TextColumn::make('title')
                    ->description(fn (CollectionEntry $record): string => '/'.$record->path())
                    ->searchable(['title', 'slug']),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('tags.name')
                    ->label('Tags')
                    ->badge()
                    ->color('gray')
                    ->placeholder('No tags'),
                TextColumn::make('date')
                    ->date('j M Y')
                    ->visible(fn (ListEntries $livewire): bool => $livewire->getCollection()->isByDate()),
                TextColumn::make('updated_at')
                    ->label('Last changed')
                    ->since()
                    ->dateTimeTooltip(),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->with('collection'))
            // The same order as on the website; by hand: the "Change order" button above the table.
            ->defaultSort(function (Builder $query, ListEntries $livewire): Builder {
                /** @var Builder<CollectionEntry> $query */
                return $query->inOrderOf($livewire->getCollection());
            })
            ->reorderable('sort', fn (ListEntries $livewire): bool => $livewire->getCollection()->order_by === CollectionOrder::Manual)
            ->reorderRecordsTriggerAction(fn (Action $action, bool $isReordering): Action => $action
                ->button()
                ->label($isReordering ? 'Done' : 'Change order'))
            // A click on a row edits the entry; "View page" / "Preview" opens it on the site.
            ->recordUrl(fn (CollectionEntry $record): string => CollectionEntryResource::getUrl('edit', ['collection' => $record->collection_id, 'record' => $record]))
            ->filters([
                SelectFilter::make('status')->options(PageStatus::class),
                SelectFilter::make('tags')
                    ->label('Tag')
                    ->relationship('tags', 'name', fn (Builder $query, ListEntries $livewire) => $query->where('collection_tags.collection_id', $livewire->getCollection()->id)),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('openOnSite')
                    ->label(fn (CollectionEntry $record): string => $record->viewLabel())
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(fn (CollectionEntry $record): string => $record->url(), shouldOpenInNewTab: true),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
