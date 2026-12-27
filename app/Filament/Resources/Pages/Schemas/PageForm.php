<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Filament\Blocks\PageBlocks;
use App\Filament\Forms\Info;
use App\Filament\Forms\PublishedToggle;
use App\Models\Page;
use App\Support\Navigation\Homepage;
use App\Support\Navigation\MenuTree;
use App\Support\Seo\PageSeo;
use Awcodes\Curator\Components\Forms\CuratorPicker;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Content')
                    ->schema([
                        self::titleField(),
                        self::showTitleToggle()
                            ->afterLabel(Info::make('Off: the page starts with its first block; the title stays for search results, the browser tab and screen readers. The homepage never shows it.')),
                        PageBlocks::field(),
                    ])
                    ->columnSpan(['lg' => 2]),
                Group::make([
                    Section::make('Publishing')
                        ->schema([
                            self::statusField(),
                            self::slugField(),
                        ]),
                    self::navigationSection(),
                    self::seoSection(),
                ])->columnSpan(['lg' => 1]),
            ])
            ->columns(['lg' => 3]);
    }

    public static function titleField(): TextInput
    {
        return TextInput::make('title')
            ->required()
            ->maxLength(255)
            ->live(onBlur: true)
            ->afterStateUpdated(function (Get $get, Set $set, ?string $old, ?string $state, string $operation): void {
                // Fill the slug from the title until someone edits it by hand.
                if ($operation === 'create' && ($get('slug') ?? '') === Str::slug((string) $old)) {
                    $set('slug', Str::slug((string) $state));
                }
            });
    }

    public static function showTitleToggle(): Toggle
    {
        return Toggle::make('show_title')
            ->label('Show the title on the page')
            ->default(true)
            ->afterLabel(Info::make('Off: the title stays for lists, search results, the browser tab and screen readers.'));
    }

    /**
     * The status column (draft/published) as an on/off switch.
     */
    private static function statusField(): Toggle
    {
        return PublishedToggle::make()
            ->rule(fn (?Page $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                if ($record !== null && ! $value && Homepage::current()->is($record)) {
                    $fail('This page is the homepage. Choose another homepage first (Settings → Navigation).');
                }
            });
    }

    /**
     * The page's own link in the navigation (App\Support\Navigation\PageNavigation saves it; all links:
     * Settings → Navigation).
     */
    private static function navigationSection(): Section
    {
        $shown = fn (Get $get): bool => (bool) $get('navigation.show');

        return Section::make('Navigation')
            ->description('Show this page in the site navigation. All links: Settings → Navigation.')
            ->collapsible()
            ->collapsed(fn (?Page $record): bool => $record?->menuLink === null)
            ->schema([
                Toggle::make('navigation.show')
                    ->label('Show in navigation')
                    ->live()
                    ->dehydrated(false),
                Select::make('navigation.parent_id')
                    ->label('Parent')
                    ->placeholder('Top level')
                    ->options(fn (?Page $record): array => MenuTree::parentOptions(without: $record?->menuLink?->id))
                    ->visible($shown)
                    ->dehydrated(false)
                    ->afterLabel(Info::make('Links under this one move up a level if the page leaves the navigation. Draft pages are hidden from visitors; the links under them take their place.')),
                TextInput::make('navigation.label')
                    ->label('Label')
                    ->maxLength(255)
                    ->placeholder(fn (Get $get): ?string => $get('title'))
                    ->afterLabel(Info::make('Empty = the page title.'))
                    ->visible($shown)
                    ->dehydrated(false),
                TextInput::make('navigation.sort_order')
                    ->label('Order')
                    ->integer()
                    ->default(0)
                    ->minValue(-999)
                    ->maxValue(999)
                    ->required($shown)
                    ->afterLabel(Info::make('Among links with the same parent: lower first, equal numbers alphabetically.'))
                    ->visible($shown)
                    ->dehydrated(false),
            ]);
    }

    private static function slugField(): TextInput
    {
        return TextInput::make('slug')
            ->label('URL')
            ->prefix('/')
            ->helperText(fn (?string $state): string => rtrim((string) config('app.url'), '/').'/'.$state)
            ->required()
            ->maxLength(255)
            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
            ->notIn(Page::RESERVED_SLUGS)
            ->unique(ignoreRecord: true)
            ->validationMessages([
                'regex' => 'Use lowercase letters, numbers and dashes only (e.g. "about-us").',
                'not_in' => 'This address is used by the system. Pick another one.',
                'unique' => 'Another page already uses this address.',
            ])
            ->afterLabel(Info::make('The page address. Filled from the title; changing it later breaks links shared before.'));
    }

    public static function seoSection(): Section
    {
        return Section::make('SEO')
            ->description('Optional. Empty fields use the page content or the site defaults (Settings → SEO).')
            ->collapsible()
            ->collapsed()
            ->schema([
                TextInput::make('seo.title')
                    ->label('Meta title')
                    ->maxLength(255)
                    ->afterLabel(Info::make('Shown in search results and browser tabs. Default: "Page title | organisation name", e.g. "About | ESN Czech Republic".')),
                Textarea::make('seo.description')
                    ->label('Meta description')
                    ->rows(3)
                    ->maxLength(320)
                    ->afterLabel(Info::make('Default: the first '.PageSeo::DESCRIPTION_LENGTH.' characters of the page text.')),
                TextInput::make('seo.keywords')
                    ->label('Keywords')
                    ->maxLength(255)
                    ->afterLabel(Info::make('Comma separated. Default: the site keywords.')),
                CuratorPicker::make('seo.image_id')
                    ->label('Share image')
                    ->afterLabel(Info::make('Shown when the page is shared (Facebook, WhatsApp…). Default: the first image in the content, else the site share image, else the ESN logo.')),
                Toggle::make('seo.noindex')
                    ->label('Hide from search engines (noindex)'),
                Toggle::make('seo.nofollow')
                    ->label('Tell search engines not to follow links (nofollow)'),
            ]);
    }
}
