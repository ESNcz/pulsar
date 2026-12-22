<?php

namespace App\Filament\Resources\CollectionEntries;

use App\Filament\Resources\CollectionEntries\Pages\CreateEntry;
use App\Filament\Resources\CollectionEntries\Pages\EditEntry;
use App\Filament\Resources\CollectionEntries\Pages\ListEntries;
use App\Filament\Resources\CollectionEntries\Schemas\EntryForm;
use App\Filament\Resources\CollectionEntries\Tables\EntriesTable;
use App\Filament\Resources\Collections\CollectionResource;
use App\Models\CollectionEntry;
use Filament\Resources\ParentResourceRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

/**
 * The entries of one collection, at /admin/collections/{collection}/entries (menu items: CollectionResource).
 */
class CollectionEntryResource extends Resource
{
    protected static ?string $model = CollectionEntry::class;

    protected static ?string $slug = 'entries';

    protected static ?string $modelLabel = 'entry';

    protected static ?string $recordTitleAttribute = 'title';

    public static function getParentResourceRegistration(): ?ParentResourceRegistration
    {
        return CollectionResource::asParent()
            ->relationship('entries')
            ->inverseRelationship('collection');
    }

    public static function form(Schema $schema): Schema
    {
        return EntryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EntriesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEntries::route('/'),
            'create' => CreateEntry::route('/create'),
            'edit' => EditEntry::route('/{record}/edit'),
        ];
    }
}
