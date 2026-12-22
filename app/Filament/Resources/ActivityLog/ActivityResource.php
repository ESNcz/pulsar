<?php

namespace App\Filament\Resources\ActivityLog;

use App\Filament\Resources\ActivityLog\Pages\ListActivities;
use App\Models\Activity;
use App\Models\CollectionEntry;
use App\Models\CollectionTag;
use App\Models\ContentCollection;
use App\Models\Media;
use App\Models\MediaFolder;
use App\Models\Page;
use App\Models\Setting;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Who changed what and when – read only. Entries older than a year are removed daily (config/activitylog.php).
 */
class ActivityResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Activity log';

    protected static ?string $modelLabel = 'activity';

    protected static ?string $pluralModelLabel = 'activity log';

    protected static ?string $slug = 'settings/activity-log';

    /** @var array<string, string> model class => label */
    public const SUBJECT_TYPES = [
        Page::class => 'Page',
        ContentCollection::class => 'Collection',
        CollectionEntry::class => 'Entry',
        CollectionTag::class => 'Tag',
        Media::class => 'Media',
        MediaFolder::class => 'Media folder',
        Setting::class => 'Setting',
        // Entries from before partners became a collection (the classes are gone).
        'App\Models\Partner' => 'Partner',
        'App\Models\PartnerCategory' => 'Partner category',
    ];

    /** @var array<string, string> */
    public const EVENTS = [
        'created' => 'Created',
        'updated' => 'Updated',
        'deleted' => 'Deleted',
        'login' => 'Signed in',
        'logout' => 'Signed out',
        'login_failed' => 'Failed sign-in',
        'update' => 'Pulsar update',
        'install' => 'Installed',
    ];

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('When')
                    ->dateTime('j M Y, H:i')
                    ->description(fn (Activity $record): string => $record->created_at?->diffForHumans() ?? '')
                    ->sortable(),
                TextColumn::make('by')
                    ->label('By')
                    ->state(fn (Activity $record): string => $record->by()),
                TextColumn::make('event')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => self::EVENTS[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => match ($state) {
                        'created', 'install' => 'success',
                        'updated', 'update' => 'info',
                        'deleted', 'login_failed' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('subject')
                    ->label('What')
                    ->state(fn (Activity $record): ?string => self::subjectLabel($record))
                    ->description(fn (Activity $record): ?string => self::changedFields($record))
                    ->placeholder(fn (Activity $record): string => $record->description)
                    ->wrap()
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->where(
                        fn (Builder $query): Builder => $query
                            ->where('description', 'like', "%{$search}%")
                            ->orWhere('properties->subject_name', 'like', "%{$search}%")
                            ->orWhere('properties->by', 'like', "%{$search}%"),
                    )),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('event')
                    ->options(self::EVENTS),
                SelectFilter::make('subject_type')
                    ->label('Type')
                    ->options(self::SUBJECT_TYPES),
            ])
            ->recordActions([
                ViewAction::make()
                    ->modalWidth('3xl'),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextEntry::make('created_at')
                    ->label('When')
                    ->dateTime('j M Y, H:i:s'),
                TextEntry::make('by')
                    ->label('By')
                    ->state(fn (Activity $record): string => $record->by()),
                TextEntry::make('event')
                    ->formatStateUsing(fn (?string $state): string => self::EVENTS[$state] ?? (string) $state),
                TextEntry::make('subject')
                    ->label('What')
                    ->state(fn (Activity $record): ?string => self::subjectLabel($record))
                    ->placeholder('—'),
                TextEntry::make('description')
                    ->columnSpanFull()
                    // Model events describe themselves ("updated") – only show real descriptions.
                    ->visible(fn (Activity $record): bool => $record->description !== $record->event),
                Section::make('Changes')
                    ->columnSpanFull()
                    ->visible(fn (Activity $record): bool => self::changes($record) !== [])
                    ->schema([
                        ViewEntry::make('attribute_changes')
                            ->hiddenLabel()
                            ->view('filament.activity-changes')
                            ->state(fn (Activity $record): array => self::changes($record)),
                    ]),
                Section::make('Details')
                    ->columnSpanFull()
                    ->visible(fn (Activity $record): bool => self::details($record) !== [])
                    ->schema(fn (Activity $record): array => collect(self::details($record))
                        ->map(fn (mixed $value, string $key): TextEntry => TextEntry::make("detail_{$key}")
                            ->label(str_replace('_', ' ', ucfirst($key)))
                            ->state(self::format($value)))
                        ->values()
                        ->all()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActivities::route('/'),
        ];
    }

    private static function subjectLabel(Activity $record): ?string
    {
        if ($record->subject_type === null) {
            return null;
        }

        $type = self::SUBJECT_TYPES[$record->subject_type] ?? class_basename($record->subject_type);

        return trim($type.': '.($record->subjectName() ?? '#'.$record->subject_id));
    }

    private static function changedFields(Activity $record): ?string
    {
        if ($record->event !== 'updated') {
            return null;
        }

        $fields = array_keys(self::changes($record));

        return $fields === [] ? null : 'Changed: '.implode(', ', $fields);
    }

    /**
     * @return array<string, array{old: string, new: string}>
     */
    public static function changes(Activity $record): array
    {
        $new = (array) ($record->attribute_changes?->get('attributes') ?? []);
        $old = (array) ($record->attribute_changes?->get('old') ?? []);
        $changes = [];

        foreach (array_unique([...array_keys($old), ...array_keys($new)]) as $field) {
            $changes[(string) $field] = [
                'old' => self::format($old[$field] ?? null),
                'new' => $record->event === 'deleted' ? '—' : self::format($new[$field] ?? null),
            ];
        }

        return $changes;
    }

    /**
     * @return array<string, mixed>
     */
    private static function details(Activity $record): array
    {
        return collect($record->properties ?? [])
            ->except(['by', 'subject_name'])
            ->filter(fn (mixed $value): bool => $value !== null && $value !== '')
            ->all();
    }

    private static function format(mixed $value): string
    {
        return match (true) {
            $value === null, $value === '' => '—',
            is_bool($value) => $value ? 'yes' : 'no',
            is_scalar($value) => (string) $value,
            default => (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        };
    }
}
