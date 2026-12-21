<?php

namespace App\Filament\Resources\Partners\Tables;

use Awcodes\Curator\Components\Tables\CuratorColumn;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PartnersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                CuratorColumn::make('logo')
                    ->label('Logo')
                    ->size(40),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('categories.name')
                    ->label('Categories')
                    ->badge()
                    ->color('gray')
                    ->placeholder('No category'),
                TextColumn::make('updated_at')
                    ->label('Last changed')
                    ->since()
                    ->dateTimeTooltip(),
            ])
            // Drag and drop sets the order (the "Reorder" button above the table).
            ->reorderable('sort')
            ->defaultSort('sort')
            ->filters([
                SelectFilter::make('categories')
                    ->label('Category')
                    ->relationship('categories', 'name'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
