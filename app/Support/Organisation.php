<?php

namespace App\Support;

use App\Support\Esn\EsnData;
use Illuminate\Support\Facades\Storage;
use Locale;

/**
 * The section or national organisation this site belongs to: its data is stored in the settings
 * ("organisation.<field>"), entered by hand or taken from ESN Accounts (App\Support\Esn\EsnData), and edited in
 * Settings → Organisation. The code (ESN_ORGANISATION_CODE) stays in .env.
 */
class Organisation
{
    /**
     * Stored fields => label. URLs are http(s) only (checked when entered or fetched).
     */
    public const array FIELDS = [
        'type' => 'type',
        'name' => 'name',
        'country' => 'country',
        'joined' => 'member since',
        'email' => 'email',
        'website' => 'website',
        'street' => 'street',
        'postal_code' => 'postal code',
        'city' => 'city',
        'cities' => 'cities',
        'latitude' => 'latitude',
        'longitude' => 'longitude',
        'university_name' => 'university',
        'university_website' => 'university website',
        'national_name' => 'national organisation',
        'national_website' => 'national organisation website',
        'facebook' => 'Facebook',
        'instagram' => 'Instagram',
        'twitter' => 'X (Twitter)',
        'video' => 'video',
        'logo' => 'logo',
    ];

    public const string TYPE_SECTION = 'section';

    public const string TYPE_NATIONAL = 'national';

    /** @var array<string, string|null>|null */
    private ?array $details = null;

    public function __construct(private readonly SiteSettings $settings) {}

    /**
     * ESN_ORGANISATION_CODE, e.g. "CZ" (ESN Czech Republic) or a section code.
     */
    public function code(): ?string
    {
        $code = config('pulsar.organisation_code');

        return is_string($code) && $code !== '' ? $code : null;
    }

    /**
     * Every field of FIELDS (null when empty). Sites installed before the data was stored read the ESN list instead.
     *
     * @return array<string, string|null>
     */
    public function details(): array
    {
        if ($this->details !== null) {
            return $this->details;
        }

        $stored = $this->settings->group('organisation');

        if (blank($stored['name'] ?? null) && $this->code() !== null) {
            $stored = EsnData::current()->detailsFor($this->code()) ?? [];
        }

        return $this->details = array_map(
            fn (mixed $value): ?string => is_scalar($value) && trim((string) $value) !== '' ? trim((string) $value) : null,
            array_intersect_key($stored, self::FIELDS) + array_fill_keys(array_keys(self::FIELDS), null),
        );
    }

    public function get(string $field): ?string
    {
        return $this->details()[$field] ?? null;
    }

    /**
     * Whether the organisation has a name, i.e. its data was entered or found.
     */
    public function isKnown(): bool
    {
        return $this->get('name') !== null;
    }

    public function isSection(): bool
    {
        return $this->get('type') !== self::TYPE_NATIONAL;
    }

    /**
     * e.g. "ESN Czech Republic"; APP_NAME when unknown.
     */
    public function name(): string
    {
        return $this->get('name') ?? (string) config('app.name');
    }

    /**
     * X (Twitter) handle from the organisation's profile link, e.g. "@ESNCzech".
     */
    public function twitterHandle(): ?string
    {
        $url = $this->get('twitter');

        if ($url === null || ! preg_match('~(?:twitter|x)\.com/@?([A-Za-z0-9_]{1,15})~i', $url, $match)) {
            return null;
        }

        return '@'.$match[1];
    }

    /**
     * Public URL of the logo stored by the site (uploaded or downloaded from ESN Accounts, never hotlinked); also
     * the last share image fallback.
     */
    public function logoUrl(): ?string
    {
        $path = $this->get('logo');

        return $path !== null && Storage::disk('public')->exists($path) ? Storage::disk('public')->url($path) : null;
    }

    /**
     * Country in English, e.g. "Czechia" for "CZ"; the stored value when it is not a country code.
     */
    public function countryName(): ?string
    {
        $country = $this->get('country');

        if ($country === null || ! preg_match('/^[A-Za-z]{2}$/', $country)) {
            return $country;
        }

        $name = Locale::getDisplayRegion('-'.strtoupper($country), 'en');

        return $name !== '' && $name !== strtoupper($country) ? $name : $country;
    }

    /**
     * OpenStreetMap link to the organisation's location.
     */
    public function mapUrl(): ?string
    {
        $latitude = $this->get('latitude');
        $longitude = $this->get('longitude');

        return is_numeric($latitude) && is_numeric($longitude)
            ? 'https://www.openstreetmap.org/?mlat='.$latitude.'&mlon='.$longitude.'#map=16/'.$latitude.'/'.$longitude
            : null;
    }
}
