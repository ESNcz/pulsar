<?php

namespace App\View\Composers;

use App\Support\Navigation\MenuTree;
use App\Support\Organisation;
use Illuminate\View\View;

/**
 * Data for the visitor site's frame (components/site/layout): the navigation and the footer, which is generated
 * from the organisation data (Settings → Organisation), not edited separately.
 */
class SiteComposer
{
    public const string ESN_INTERNATIONAL = 'https://esn.org';

    public const string ESNCARD = 'https://esncard.org';

    public function __construct(private readonly Organisation $organisation) {}

    /**
     * Without a working database (setup not finished, an outage) the frame still renders – an empty menu and a
     * minimal footer – so a 404 never turns into a 500. The real failure is reported where it happens.
     */
    public function compose(View $view): void
    {
        $view->with([
            'siteMenu' => rescue(fn (): array => MenuTree::build(), [], false),
            'siteOrganisation' => rescue(fn (): array => $this->organisation(), fn (): array => self::fallbackOrganisation(), false),
        ]);
    }

    /**
     * @return array{name: string, logo_url: null, address: list<string>, email: null, map_url: null, network: list<array{label: string, url: string}>, social: list<array{label: string, url: string}>}
     */
    public static function fallbackOrganisation(): array
    {
        return [
            'name' => (string) config('app.name'),
            'logo_url' => null,
            'address' => [],
            'email' => null,
            'map_url' => null,
            'network' => [
                ['label' => 'ESN International', 'url' => self::ESN_INTERNATIONAL],
                ['label' => 'ESNcard', 'url' => self::ESNCARD],
            ],
            'social' => [],
        ];
    }

    /**
     * @return array{name: string, logo_url: ?string, address: list<string>, email: ?string, map_url: ?string, network: list<array{label: string, url: string}>, social: list<array{label: string, url: string}>}
     */
    public function organisation(): array
    {
        $organisation = $this->organisation;
        $locality = trim(implode(' ', array_filter([$organisation->get('postal_code'), $organisation->get('city')])));

        return [
            'name' => $organisation->name(),
            'logo_url' => $organisation->logoUrl(),
            'address' => array_values(array_filter([$organisation->get('street'), $locality, $organisation->countryName()])),
            'email' => $organisation->get('email'),
            'map_url' => $organisation->mapUrl(),
            'network' => self::links([
                'ESN International' => self::ESN_INTERNATIONAL,
                (string) $organisation->get('national_name') => $organisation->isSection() ? $organisation->get('national_website') : null,
                'ESNcard' => self::ESNCARD,
            ]),
            'social' => self::links([
                'Facebook' => $organisation->get('facebook'),
                'Instagram' => $organisation->get('instagram'),
                'X' => $organisation->get('twitter'),
                str_contains((string) $organisation->get('video'), 'youtu') ? 'YouTube' : 'Video' => $organisation->get('video'),
            ]),
        ];
    }

    /**
     * @param  array<string, ?string>  $links  label => URL; empty labels or URLs are left out
     * @return list<array{label: string, url: string}>
     */
    private static function links(array $links): array
    {
        return collect($links)
            ->filter(fn (?string $url, string $label): bool => $label !== '' && filled($url))
            ->map(fn (string $url, string $label): array => ['label' => $label, 'url' => $url])
            ->values()
            ->all();
    }
}
