<?php

namespace App\Setup;

/**
 * ESN organisations bundled with each release (resources/data):
 *   countries.json – national organisations:
 *     [{"code": "CZ", "cc": "CZ", "label": "ESN Czech Republic", "country": "Czechia", "state": "active"}, …]
 *   sections.json – local sections:
 *     [{"code": "CZ-BRNO-VUT", "label": "ESN VUT Brno", "cc": "CZ", "state": "active"}, …]
 *
 * Extra fields are ignored. Only organisations with "state": "active" are offered.
 */
final class SectionDirectory
{
    /** @var list<array<string, mixed>>|null */
    private ?array $sections = null;

    /** @var list<array<string, mixed>>|null */
    private ?array $countries = null;

    public function __construct(private readonly string $dataPath) {}

    public static function bundled(): self
    {
        return new self(resource_path('data'));
    }

    public function isEmpty(): bool
    {
        return $this->activeSections() === [] && $this->activeNationalOrganisations() === [];
    }

    /**
     * @return array<string, string> code => "ESN Czech Republic (CZ)"
     */
    public function nationalOrganisations(): array
    {
        $options = [];

        foreach ($this->activeNationalOrganisations() as $organisation) {
            $code = (string) $this->string($organisation, 'code');
            $label = $this->string($organisation, 'label');
            $options[$code] = $label === null ? $code : "{$label} ({$code})";
        }

        asort($options);

        return $options;
    }

    /**
     * Countries that have at least one active section.
     *
     * @return array<string, string> cc => label
     */
    public function countries(): array
    {
        $labels = [];

        foreach ($this->loadCountries() as $country) {
            $cc = $this->string($country, 'cc');

            if ($cc !== null) {
                $labels[strtoupper($cc)] = $this->string($country, 'country') ?? $this->string($country, 'label') ?? $cc;
            }
        }

        $options = [];

        foreach ($this->activeSections() as $section) {
            $cc = strtoupper($this->string($section, 'cc') ?? '');

            if ($cc !== '') {
                $options[$cc] = $labels[$cc] ?? $cc;
            }
        }

        asort($options);

        return $options;
    }

    /**
     * @return array<string, string> code => label
     */
    public function sectionsIn(?string $cc): array
    {
        if (blank($cc)) {
            return [];
        }

        $options = [];

        foreach ($this->activeSections() as $section) {
            if (strtoupper($this->string($section, 'cc') ?? '') === strtoupper($cc)) {
                $code = (string) $this->string($section, 'code');
                $label = $this->string($section, 'label');
                $options[$code] = $label === null ? $code : "{$label} ({$code})";
            }
        }

        asort($options);

        return $options;
    }

    /**
     * Name of an active local section or national organisation.
     */
    public function label(string $code): ?string
    {
        $organisation = $this->find($code);

        return $organisation === null ? null : ($this->string($organisation, 'label') ?? $code);
    }

    /**
     * Data of an active local section or national organisation (label, website, twitter, …).
     *
     * @return array<string, mixed>|null
     */
    public function find(string $code): ?array
    {
        foreach ([...$this->activeSections(), ...$this->activeNationalOrganisations()] as $organisation) {
            if ($this->string($organisation, 'code') === $code) {
                return $organisation;
            }
        }

        return null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function activeSections(): array
    {
        return $this->sections ??= array_values(array_filter(
            $this->load('sections.json'),
            fn (array $section): bool => $this->string($section, 'code') !== null
                && $this->string($section, 'state') === 'active',
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function loadCountries(): array
    {
        return $this->countries ??= $this->load('countries.json');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function activeNationalOrganisations(): array
    {
        return array_values(array_filter(
            $this->loadCountries(),
            fn (array $organisation): bool => $this->string($organisation, 'code') !== null
                && $this->string($organisation, 'state') === 'active',
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function load(string $file): array
    {
        $path = $this->dataPath.DIRECTORY_SEPARATOR.$file;

        if (! is_file($path)) {
            return [];
        }

        $data = json_decode((string) file_get_contents($path), true);

        if (! is_array($data)) {
            return [];
        }

        return array_values(array_filter($data, is_array(...)));
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function string(array $item, string $key): ?string
    {
        $value = $item[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }
}
