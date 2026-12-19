<?php

namespace App\Support;

use App\Setup\SectionDirectory;

/**
 * The section or national organisation this site belongs to (ESN_ORGANISATION_CODE),
 * read from the bundled ESN data.
 */
class Organisation
{
    /** @var array<string, mixed>|null */
    private ?array $data;

    public function __construct(SectionDirectory $directory)
    {
        $code = config('pulsar.organisation_code');

        $this->data = is_string($code) && $code !== '' ? $directory->find($code) : null;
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
}
