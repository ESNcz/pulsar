<?php

namespace App\Support;

use App\Setup\SectionDirectory;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * The section or national organisation this site belongs to (ESN_ORGANISATION_CODE),
 * read from the bundled ESN data.
 */
class Organisation
{
    private ?string $code;

    /** @var array<string, mixed>|null */
    private ?array $data;

    public function __construct(SectionDirectory $directory)
    {
        $code = config('pulsar.organisation_code');
        $this->code = is_string($code) && $code !== '' ? $code : null;

        $this->data = $this->code === null ? null : $directory->find($this->code);
    }

    /**
     * e.g. "ESN Czech Republic"; APP_NAME when the code is unknown.
     */
    public function name(): string
    {
        $label = $this->data['label'] ?? null;

        return is_string($label) && $label !== '' ? $label : (string) config('app.name');
    }

    /**
     * X (Twitter) handle from the organisation's profile link, e.g. "@ESNCzech".
     */
    public function twitterHandle(): ?string
    {
        $url = $this->data['twitter'] ?? null;

        if (! is_string($url) || ! preg_match('~(?:twitter|x)\.com/@?([A-Za-z0-9_]{1,15})~i', $url, $match)) {
            return null;
        }

        return '@'.$match[1];
    }

    /**
     * Logo URL from the ESN data (hosted by accounts.esn.org), used as the last share image fallback.
     */
    public function logoUrl(): ?string
    {
        $url = $this->data['logo'] ?? null;

        return is_string($url) && str_starts_with($url, 'https://') ? $url : null;
    }

    /**
     * ESN_ORGANISATION_CODE, e.g. "CZ" (ESN Czech Republic) or a section code.
     */
    public function code(): ?string
    {
        return $this->code;
    }

    /**
     * Whether the code was found among the active organisations in the bundled data.
     */
    public function isKnown(): bool
    {
        return $this->data !== null;
    }

    /**
     * Everything the bundled ESN data says about the organisation, cleaned up for display
     * (URLs limited to http(s), empty values as null). Null when the code is unknown.
     *
     * @return array<string, mixed>|null
     */
    public function details(): ?array
    {
        if ($this->data === null) {
            return null;
        }

        $address = $this->text($this->data['address']['street_address'] ?? null);
        $cities = array_filter(array_map(
            fn (mixed $city): ?string => is_array($city) ? $this->text($city['name'] ?? null) : null,
            is_array($this->data['cities'] ?? null) ? $this->data['cities'] : [],
        ));
        $latitude = $this->data['geolocation']['lat'] ?? null;
        $longitude = $this->data['geolocation']['lng'] ?? null;
        $updated = $this->data['updated'] ?? null;

        return [
            'code' => $this->code,
            'name' => $this->name(),
            // National organisations use the country code as their code ("CZ"); sections add a suffix ("CZ-BRNO-VUT").
            'type' => $this->code === $this->text($this->data['cc'] ?? null) ? 'National organisation' : 'Local section',
            'country' => $this->text($this->data['country'] ?? null),
            'joined' => $this->text($this->data['joined'] ?? null),
            'updated' => is_numeric($updated) ? CarbonImmutable::createFromTimestamp((int) $updated) : null,
            'email' => $this->text($this->data['email'] ?? null),
            'website' => $this->url($this->data['website'] ?? null),
            'address' => $address === null ? null : (string) preg_replace('/\R+/', "\n", $address),
            'cities' => $cities === [] ? null : implode(', ', $cities),
            'map' => is_numeric($latitude) && is_numeric($longitude)
                ? 'https://www.openstreetmap.org/?mlat='.$latitude.'&mlon='.$longitude.'#map=16/'.$latitude.'/'.$longitude
                : null,
            'university_name' => $this->text($this->data['university_name'] ?? null),
            'university_website' => $this->url($this->data['university_website'] ?? null),
            'facebook' => $this->url($this->data['facebook'] ?? null),
            'instagram' => $this->url($this->data['instagram'] ?? null),
            'twitter' => $this->url($this->data['twitter'] ?? null),
            'video' => $this->url($this->data['video'] ?? null),
            'logo' => $this->logoUrl(),
        ];
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    private function url(mixed $value): ?string
    {
        $url = $this->text($value);

        return $url === null || ! preg_match('~^https?://~i', $url) ? null : Str::sanitizeUrl($url);
    }
}
