<?php

namespace App\Filament\Resources\Pages\Tables;

use App\Enums\PageStatus;
use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use App\Support\Navigation\Homepage;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->description(fn (Page $record): string => '/'.$record->slug)
                    ->searchable(['title', 'slug'])
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('homepage')
                    ->label('')
                    ->state(fn (Page $record): ?string => Homepage::current()->is($record) ? 'Homepage' : null)
                    ->badge()
                    ->icon(Heroicon::OutlinedHome)
                    ->color('primary'),
                IconColumn::make('in_navigation')
                    ->label('In navigation')
                    ->state(fn (Page $record): bool => $record->menuLink !== null)
                    ->icon(fn (bool $state): ?Heroicon => $state ? Heroicon::OutlinedCheckCircle : null)
                    ->color('success'),
                TextColumn::make('updated_at')
                    ->label('Last changed')
                    ->since()
                    ->dateTimeTooltip()
                    ->sortable(),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with('menuLink'))
            // A click on a row edits the page; "View page" / "Preview" opens it on the site.
            ->recordUrl(fn (Page $record): string => PageResource::getUrl('edit', ['record' => $record]))
            ->defaultSort('updated_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options(PageStatus::class),
            ])
            ->recordActions([
                EditAction::make(),
                // Not named "view": Filament would make it the row's click target.
                Action::make('openOnSite')
                    ->label(fn (Page $record): string => $record->viewLabel())
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(fn (Page $record): string => $record->url(), shouldOpenInNewTab: true),
                Action::make('setAsHomepage')
                    ->label('Set as homepage')
                    ->icon(Heroicon::OutlinedHome)
                    ->color('gray')
                    ->visible(fn (Page $record): bool => $record->status === PageStatus::Published && ! Homepage::current()->is($record))
                    ->requiresConfirmation()
                    ->modalDescription(fn (Page $record): string => "Visitors will see \"{$record->title}\" at the start page of the site (/).")
                    ->action(function (Page $record): void {
                        Homepage::current()->set($record);
                        Notification::make()->success()->title("\"{$record->title}\" is now the homepage")->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // The homepage is skipped (PagePolicy) – the notification says so.
                    DeleteBulkAction::make()->authorizeIndividualRecords('delete'),
                ]),
            ]);
    }
}
