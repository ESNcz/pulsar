<?php

namespace App\Filament\Pages;

use App\Filament\Forms\Info;
use App\Support\SiteSettings;
use Awcodes\Curator\Components\Forms\CuratorPicker;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Site-wide SEO defaults, used when a page leaves its own SEO fields empty.
 *
 * @property-read Schema $form
 */
class SeoSettings extends Page
{
    /** Setting keys, stored as "seo.<key>". */
    public const array KEYS = [
        'description', 'keywords', 'image_id',
        'noindex', 'nofollow',
    ];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlass;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'SEO';

    protected static ?string $title = 'SEO settings';

    protected static ?string $slug = 'settings/seo';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(SiteSettings $settings): void
    {
        $this->form->fill($settings->group('seo'));
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Defaults for pages')
                    ->description('Used when a page leaves the field empty and nothing can be taken from its content.')
                    ->schema([
                        Textarea::make('description')
                            ->label('Meta description')
                            ->rows(3)
                            ->maxLength(320),
                        TextInput::make('keywords')
                            ->maxLength(255)
                            ->afterLabel(Info::make('Comma separated.')),
                        CuratorPicker::make('image_id')
                            ->label('Share image')
                            ->afterLabel(Info::make('Shown when a page without images is shared. 1200 × 630 px works best. Default: the organisation\'s logo (Settings → Organisation).')),
                    ]),
                Section::make('Search engines')
                    ->schema([
                        Toggle::make('noindex')
                            ->label('Hide the whole site from search engines (noindex)')
                            ->afterLabel(Info::make('For a site that is not ready yet.')),
                        Toggle::make('nofollow')
                            ->label('Tell search engines not to follow links (nofollow)'),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save'),
        ]);
    }

    public function save(SiteSettings $settings): void
    {
        $state = $this->form->getState();

        $settings->putGroup('seo', array_intersect_key($state, array_flip(self::KEYS)));

        Notification::make()->success()->title('Saved')->send();
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label('Save')
                ->submit('form')
                ->formId('form')
                ->keyBindings(['mod+s']),
        ];
    }
}
