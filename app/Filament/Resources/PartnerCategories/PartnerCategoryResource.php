<?php

namespace App\Filament\Resources\PartnerCategories;

use App\Filament\Resources\PartnerCategories\Pages\ManagePartnerCategories;
use App\Models\PartnerCategory;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * The partner categories, edited in modals on one page (Partners → Categories).
 */
class PartnerCategoryResource extends Resource
{
    protected static ?string $model = PartnerCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    /**
     * Not in the menu: reached from the partners list ("Categories" button). Its routes start with
     * "partners." (slug partners/categories), so Partners stays highlighted in the menu here.
     */
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $modelLabel = 'partner category';

    protected static ?string $slug = 'partners/categories';

    protected static ?string $recordTitleAttribute = 'name';

    public static function nameField(): TextInput
    {
        return TextInput::make('name')
            ->required()
            ->maxLength(100)
            ->unique(PartnerCategory::class, ignoreRecord: true)
            ->placeholder('Main partners');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                self::nameField(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name'),
                TextColumn::make('partners_count')
                    ->label('Partners')
                    ->counts('partners'),
            ])
            ->reorderable('sort')
            ->defaultSort('sort')
            ->paginated(false)
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->modalDescription('Its partners stay; they are only removed from this category.'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePartnerCategories::route('/'),
        ];
    }
}
