<?php

namespace App\Support\Esn;

use App\Setup\SectionDirectory;
use App\Support\Organisation;
use App\Support\SiteSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Takes the organisation's data from ESN Accounts into the site's own settings (see App\Support\Organisation).
 *
 * ESN Accounts is called only by the setup and by "Fetch from ESN Accounts" in Settings → Organisation – never by
 * visitors' pages or on a schedule. The downloaded lists of organisations (storage/app/private/pulsar/esn) feed the
 * setup's picker; until they are downloaded, or when ESN Accounts is blocked, the lists bundled with the release are used.
 */
class EsnData
{
    /** Where logos are kept on the public disk (downloaded or uploaded). */
    public const string LOGO_DIRECTORY = 'organisation';

    public function __construct(private readonly EsnAccounts $accounts, private readonly string $path) {}

    public static function current(): self
    {
        return app(self::class);
    }

    public function hasLists(): bool
    {
        return is_file($this->path('countries.json')) && is_file($this->path('sections.json'));
    }

    /**
     * The downloaded lists, else the ones bundled with the release.
     */
    public function directory(): SectionDirectory
    {
        return $this->hasLists() ? new SectionDirectory($this->path) : SectionDirectory::bundled();
    }

    /**
     * Downloads both lists; the old copy stays when anything fails.
     */
    public function downloadLists(): void
    {
        $countries = $this->accounts->countries();
        $sections = $this->accounts->sections();

        File::ensureDirectoryExists($this->path);
        $this->write('countries.json', $countries);
        $this->write('sections.json', $sections);
    }

    /**
     * The organisation's record from the lists, as Organisation fields (without the logo).
     *
     * @return array<string, string|null>|null
     */
    public function detailsFor(string $code): ?array
    {
        $directory = $this->directory();
        $record = $directory->find($code);

        if ($record === null) {
            return null;
        }

        $address = is_array($record['address'] ?? null) ? $record['address'] : [];
        $cc = $this->text($record['cc'] ?? null);
        $national = $cc === null ? null : $directory->find(strtoupper($cc));
        $isNational = $code === $cc;
        $cities = array_filter(array_map(
            fn (mixed $city): ?string => is_array($city) ? $this->text($city['name'] ?? null) : null,
            is_array($record['cities'] ?? null) ? $record['cities'] : [],
        ));

        return [
            'type' => $isNational ? Organisation::TYPE_NATIONAL : Organisation::TYPE_SECTION,
            'name' => $this->text($record['label'] ?? null) ?? $code,
            'country' => $this->text($record['country'] ?? null) ?? $this->text($address['country'] ?? null),
            'joined' => $this->text($record['joined'] ?? null),
            'email' => $this->text($record['email'] ?? null),
            'website' => $this->url($record['website'] ?? null),
            'street' => $this->text(trim(($address['address_line1'] ?? '').' '.($address['address_line2'] ?? ''))),
            'postal_code' => $this->text($address['postal_code'] ?? null),
            'city' => $this->text($address['locality'] ?? null),
            'cities' => $cities === [] ? null : implode(', ', $cities),
            'latitude' => is_numeric($record['geolocation']['lat'] ?? null) ? (string) $record['geolocation']['lat'] : null,
            'longitude' => is_numeric($record['geolocation']['lng'] ?? null) ? (string) $record['geolocation']['lng'] : null,
            'university_name' => $this->text($record['university_name'] ?? null),
            'university_website' => $this->url($record['university_website'] ?? null),
            'national_name' => $isNational || $national === null ? null : $this->text($national['label'] ?? null),
            'national_website' => $isNational || $national === null ? null : $this->url($national['website'] ?? null),
            'facebook' => $this->url($record['facebook'] ?? null),
            'instagram' => $this->url($record['instagram'] ?? null),
            'twitter' => $this->url($record['twitter'] ?? null),
            'video' => $this->url($record['video'] ?? null),
        ];
    }

    /**
     * Setup: stores the organisation's data from the lists the setup used, then tries to download its logo.
     *
     * @return list<string> warnings (the logo could not be downloaded)
     */
    public function import(string $code): array
    {
        $details = $this->detailsFor($code) ?? throw new EsnAccountsUnavailable("\"{$code}\" is not in the ESN list.");

        $this->settings()->putGroup('organisation', [
            ...$details,
            'fetched_at' => $this->hasLists() ? CarbonImmutable::now()->toIso8601String() : null,
        ]);

        try {
            $logo = $this->downloadLogo($code, null);
            $this->settings()->putGroup('organisation', ['logo' => $logo]);

            return [];
        } catch (EsnAccountsUnavailable $exception) {
            return ['The logo could not be downloaded from ESN Accounts ('.$exception->getMessage().'). Upload it or fetch it later in Settings → Organisation.'];
        }
    }

    /**
     * "Fetch from ESN Accounts": downloads everything again, stores it and says what changed – field names of
     * Organisation::FIELDS, or ["not_found"] when ESN Accounts no longer lists the organisation as active (nothing
     * is changed then). Fields typed in by hand are replaced; the logo stays when ESN Accounts has none.
     *
     * @return list<string>
     */
    public function refresh(string $code): array
    {
        $this->downloadLists();
        $details = $this->detailsFor($code);

        if ($details === null) {
            return ['not_found'];
        }

        $stored = $this->settings()->group('organisation');
        $changes = array_keys(array_filter(
            $details,
            fn (?string $value, string $key): bool => $value !== ($this->text($stored[$key] ?? null)),
            ARRAY_FILTER_USE_BOTH,
        ));

        $logo = $this->downloadLogo($code, $this->text($stored['logo'] ?? null));

        if ($logo !== $this->text($stored['logo'] ?? null)) {
            $changes[] = 'logo';
        }

        $this->settings()->putGroup('organisation', [
            ...$details,
            'logo' => $logo,
            'fetched_at' => CarbonImmutable::now()->toIso8601String(),
        ]);

        return $changes;
    }

    /**
     * Downloads the logo the lists name for $code and returns its path on the public disk: $current when the
     * image is the same or ESN Accounts has no logo.
     */
    public function downloadLogo(string $code, ?string $current): ?string
    {
        $url = $this->directory()->find($code)['logo'] ?? null;

        if (! is_string($url) || $url === '') {
            return $current;
        }

        $logo = $this->accounts->logo($url);
        $disk = Storage::disk('public');

        if ($current !== null && $disk->exists($current) && hash_equals(sha1((string) $disk->get($current)), sha1($logo['body']))) {
            return $current;
        }

        // A new name each time, so browsers and caches never keep the old image.
        $path = self::LOGO_DIRECTORY.'/esn-'.substr(sha1($logo['body']), 0, 10).'.'.$logo['extension'];
        $disk->put($path, $logo['body']);

        if ($current !== null && $current !== $path && str_starts_with($current, self::LOGO_DIRECTORY.'/')) {
            $disk->delete($current);
        }

        return $path;
    }

    private function settings(): SiteSettings
    {
        return app(SiteSettings::class);
    }

    private function path(string $file): string
    {
        return $this->path.DIRECTORY_SEPARATOR.$file;
    }

    private function text(mixed $value): ?string
    {
        return is_scalar($value) && trim((string) $value) !== '' ? trim((string) $value) : null;
    }

    private function url(mixed $value): ?string
    {
        $url = $this->text($value);

        return $url === null || ! preg_match('~^https?://~i', $url) ? null : Str::sanitizeUrl($url);
    }

    /**
     * @param  array<mixed>  $data
     */
    private function write(string $file, array $data): void
    {
        $temporary = $this->path($file.'.tmp');
        File::put($temporary, (string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        File::move($temporary, $this->path($file));
    }
}
