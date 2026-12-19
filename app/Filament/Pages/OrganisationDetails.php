<?php

namespace App\Filament\Pages;

use App\Support\Organisation;
use BackedEnum;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Read-only view of what the bundled ESN data (resources/data) says about this site's organisation.
 */
class OrganisationDetails extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Organisation';

    protected static ?string $title = 'Organisation';

    protected static ?string $slug = 'settings/organisation';

    public function content(Schema $schema): Schema
    {
        $organisation = app(Organisation::class);
        $details = $organisation->details();

        if ($details === null) {
            return $schema->components([
                Callout::make('Organisation not found')
                    ->warning()
                    ->description('ESN_ORGANISATION_CODE "'.($organisation->code() ?? '(not set)').'" is not an active organisation in the ESN data bundled with Pulsar. Check the code in .env (e.g. "CZ" for ESN Czech Republic); page titles use the site name until it matches.'),
            ]);
        }

        $isSection = $details['type'] === 'Local section';

        return $schema->components([
            Callout::make('From ESN Accounts')
                ->info()
                ->description('This data comes from ESN Accounts (accounts.esn.org) and is bundled with Pulsar, so it cannot be edited here. Change it in ESN Accounts; it arrives with the next Pulsar update. Pulsar uses the name in page titles, the logo as the default share image and the X link for the X handle.'),
            Section::make('Organisation')
                ->columns(['md' => 2])
                ->schema([
                    ImageEntry::make('logo')
                        ->state($details['logo'])
                        ->imageHeight(80)
                        ->placeholder('No logo')
                        ->columnSpanFull(),
                    $this->entry('name', 'Name', $details),
                    $this->entry('code', 'Code', $details)
                        ->copyable(),
                    $this->entry('type', 'Type', $details),
                    $this->entry('country', 'Country', $details),
                    $this->entry('joined', 'Member of ESN since', $details)
                        ->visible($isSection),
                    TextEntry::make('updated')
                        ->label('Last changed in ESN Accounts')
                        ->state($details['updated'])
                        ->date()
                        ->placeholder('—'),
                ]),
            Section::make('Contact')
                ->columns(['md' => 2])
                ->schema([
                    $this->entry('email', 'Email', $details)
                        ->url(fn (?string $state): ?string => $state === null ? null : 'mailto:'.$state)
                        ->copyable(),
                    $this->link('website', 'Website', $details),
                    $this->entry('address', 'Address', $details)
                        ->listWithLineBreaks()
                        ->state($details['address'] === null ? null : explode("\n", $details['address'])),
                    $this->entry('cities', 'Cities', $details)
                        ->visible($isSection),
                    TextEntry::make('map')
                        ->label('Location')
                        ->state($details['map'] === null ? null : 'Show on map')
                        ->url($details['map'], shouldOpenInNewTab: true)
                        ->color('primary')
                        ->placeholder('—')
                        ->visible($isSection),
                ]),
            Section::make('University')
                ->columns(['md' => 2])
                ->visible($isSection)
                ->schema([
                    $this->entry('university_name', 'Name', $details),
                    $this->link('university_website', 'Website', $details),
                ]),
            Section::make('Social media')
                ->columns(['md' => 2])
                ->schema([
                    $this->link('facebook', 'Facebook', $details),
                    $this->link('instagram', 'Instagram', $details),
                    $this->link('twitter', 'X (Twitter)', $details),
                    $this->link('video', 'Video', $details),
                ]),
        ]);
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function entry(string $key, string $label, array $details): TextEntry
    {
        return TextEntry::make($key)
            ->label($label)
            ->state($details[$key])
            ->placeholder('—');
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function link(string $key, string $label, array $details): TextEntry
    {
        return $this->entry($key, $label, $details)
            ->url($details[$key], shouldOpenInNewTab: true)
            ->color('primary');
    }
}
