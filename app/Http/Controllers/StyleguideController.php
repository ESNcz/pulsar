<?php

namespace App\Http\Controllers;

use App\Filament\Blocks\HtmlBlock;
use App\Models\MenuLink;
use App\Models\Page;
use App\Support\Navigation\MenuItem;
use App\Support\Pages\HtmlExamples;
use App\Support\Pages\PageBlocks;
use App\View\Composers\SiteComposer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * UI kit of the visitor site (/styleguide, public but hidden from search engines): tokens and components with sample data, so the
 * design can be checked without content. See docs/design-system.md.
 */
class StyleguideController extends Controller
{
    public function __invoke(): View
    {
        return view('styleguide', [
            'colours' => $this->colours(),
            'menu' => $this->menu(),
            'organisation' => [
                'name' => 'ESN Czech Republic',
                'logo_url' => null,
                'address' => ['Example street 1', '110 00 Praha', 'Czechia'],
                'email' => 'info@example.org',
                'map_url' => 'https://www.openstreetmap.org/?mlat=50.0875&mlon=14.4214#map=16/50.0875/14.4214',
                'network' => [
                    ['label' => 'ESN International', 'url' => SiteComposer::ESN_INTERNATIONAL],
                    ['label' => 'ESNcard', 'url' => SiteComposer::ESNCARD],
                ],
                'social' => [
                    ['label' => 'Facebook', 'url' => 'https://facebook.com/'],
                    ['label' => 'Instagram', 'url' => 'https://instagram.com/'],
                ],
            ],
        ]);
    }

    /**
     * Help for editors: examples for the Custom HTML block, rendered like on a page, with their code.
     */
    public function customHtml(Request $request, PageBlocks $blocks): View
    {
        return view('styleguide-html', [
            'examples' => array_map(fn (array $example): array => [
                ...$example,
                'blocks' => $blocks->for(new Page(['content' => [
                    ['type' => HtmlBlock::NAME, 'data' => ['html' => $example['html'], 'css' => $example['css']]],
                ]]), $request),
            ], HtmlExamples::all(withPhoto: auth('pulsar')->check())),
        ]);
    }

    /**
     * Preview of an error page (debug mode shows the stack trace instead of the 5xx pages).
     */
    public function error(int $code): Response
    {
        abort_unless($code >= 400 && $code <= 599, 404);

        return response()->view($code >= 500 ? 'errors.5xx' : 'errors.4xx', ['exception' => new HttpException($code)], $code);
    }

    /**
     * ESN colours with their WCAG contrast against white and black text, and the text colour on the fill (white
     * wherever it reaches 4.5:1, the minimum used for all text).
     *
     * @return list<array{name: string, fill: string, white: float, black: float, on: string}>
     */
    private function colours(): array
    {
        $colours = [
            'ESN Cyan' => '#00aeef',
            'ESN Magenta' => '#ec008c',
            'ESN Green' => '#7ac143',
            'ESN Orange' => '#f47b20',
            'ESN Dark Blue' => '#2e3192',
        ];

        return collect($colours)->map(function (string $fill, string $name): array {
            $white = self::contrast($fill, '#ffffff');
            $black = self::contrast($fill, '#000000');

            return [
                'name' => $name,
                'fill' => $fill,
                'white' => $white,
                'black' => $black,
                'on' => $white >= 4.5 ? 'white' : 'black',
            ];
        })->values()->all();
    }

    /**
     * WCAG 2 contrast ratio of two hex colours, e.g. 4.5 (rounded to two decimals).
     */
    private static function contrast(string $first, string $second): float
    {
        $luminance = function (string $hex): float {
            $channels = array_map(function (string $pair): float {
                $value = hexdec($pair) / 255;

                return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
            }, str_split(ltrim($hex, '#'), 2));

            return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
        };
        $lighter = max($luminance($first), $luminance($second));
        $darker = min($luminance($first), $luminance($second));

        return round(($lighter + 0.05) / ($darker + 0.05), 2);
    }

    /**
     * @return list<MenuItem>
     */
    private function menu(): array
    {
        $item = fn (string $label, string $path, array $children = []): MenuItem => new MenuItem(new MenuLink, $label, url($path), false, 0, $children);

        return [
            $item('About us', '/about', [
                $item('Our team', '/about/team', [
                    $item('Board', '/about/team/board'),
                    $item('Coordinators', '/about/team/coordinators'),
                ]),
                $item('Partners', '/partners'),
                $item('Contact', '/contact'),
            ]),
            $item('ESNcard', '/esncard'),
            $item('Events', '/events', [
                $item('Upcoming events', '/events/upcoming'),
                $item('Trips', '/events/trips'),
            ]),
            $item('Buddy programme', '/buddy'),
            $item('Styleguide', '/styleguide'),
            $item('Join us', '/join-us'),
        ];
    }
}
