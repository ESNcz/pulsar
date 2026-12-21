<?php

namespace App\Support\Seo;

use App\Filament\Blocks\ImageBlock;
use App\Filament\Blocks\RichTextBlock;
use App\Filament\Blocks\TextImageBlock;
use App\Models\Media;
use App\Models\Page;
use App\Models\Partner;
use App\Support\Navigation\Homepage;
use App\Support\Organisation;
use App\Support\Pages\PageBlocks;
use App\Support\SiteSettings;
use Illuminate\Support\Str;

/**
 * Final meta tags for a page. Each value comes from the first of:
 * the page's SEO field → something derived from the page → the site default
 * (Settings → SEO) → the organisation's data (name, logo, X handle).
 * The site name is always the organisation's name, e.g. "ESN Czech Republic".
 */
class PageSeo
{
    public const int DESCRIPTION_LENGTH = 160;

    /** ESN dark blue (from the logo), colours the browser bar on phones. */
    public const string THEME_COLOR = '#2E3192';

    public function __construct(private SiteSettings $settings, private Organisation $organisation) {}

    /**
     * @return array{
     *     title: string,
     *     description: ?string,
     *     keywords: ?string,
     *     robots: string,
     *     canonical: string,
     *     image: ?string,
     *     site_name: string,
     *     og_type: string,
     *     twitter_card: string,
     *     twitter_site: ?string,
     *     theme_color: string,
     * }
     */
    public function for(Page $page): array
    {
        $site = $this->settings->group('seo');

        $image = $this->imageUrl($page->seoValue('image_id'))
            ?? $this->absoluteOrNull($this->firstImageSrc($page))
            ?? $this->imageUrl($site['image_id'] ?? null);
        $logo = $image === null ? $this->organisation->logoUrl() : null;

        return [
            'title' => $page->seoValue('title') ?? $page->title.' | '.$this->organisation->name(),
            'description' => $page->seoValue('description') ?? $this->describe($page) ?? ($site['description'] ?? null),
            'keywords' => $page->seoValue('keywords') ?? ($site['keywords'] ?? null),
            'robots' => $this->robots(
                noindex: (bool) $page->seoValue('noindex') || (bool) ($site['noindex'] ?? false),
                nofollow: (bool) $page->seoValue('nofollow') || (bool) ($site['nofollow'] ?? false),
            ),
            // The homepage's address is "/" (its own slug redirects there).
            'canonical' => $this->absolute(Homepage::current()->is($page) ? '/' : $page->slug),
            'image' => $image ?? $logo,
            'site_name' => $this->organisation->name(),
            'og_type' => 'website',
            // The logo is small and square: the small card suits it.
            'twitter_card' => $image === null ? 'summary' : 'summary_large_image',
            'twitter_site' => $this->organisation->twitterHandle(),
            'theme_color' => self::THEME_COLOR,
        ];
    }

    /**
     * Meta tags of a partner's page: its name, the start of its description and its logo; the rest as for pages
     * (site defaults, organisation).
     *
     * @return array{title: string, description: ?string, keywords: ?string, robots: string, canonical: string, image: ?string, site_name: string, og_type: string, twitter_card: string, twitter_site: ?string, theme_color: string}
     */
    public function forPartner(Partner $partner): array
    {
        $site = $this->settings->group('seo');
        $image = $partner->logo === null ? null : $this->absolute((string) $partner->logo->url);
        $image ??= $this->imageUrl($site['image_id'] ?? null);

        return [
            'title' => $partner->name.' | '.$this->organisation->name(),
            'description' => self::excerpt($partner->description) ?? ($site['description'] ?? null),
            'keywords' => $site['keywords'] ?? null,
            'robots' => $this->robots(noindex: (bool) ($site['noindex'] ?? false), nofollow: (bool) ($site['nofollow'] ?? false)),
            'canonical' => $this->absolute('partners/'.$partner->slug),
            'image' => $image ?? $this->organisation->logoUrl(),
            'site_name' => $this->organisation->name(),
            'og_type' => 'website',
            'twitter_card' => 'summary',
            'twitter_site' => $this->organisation->twitterHandle(),
            'theme_color' => self::THEME_COLOR,
        ];
    }

    /**
     * First ~160 characters of the page text, tags stripped, cut at a word.
     */
    public function describe(Page $page): ?string
    {
        return self::excerpt($page->contentHtml());
    }

    /**
     * Plain text of rich text (sanitised first, so no script or style content), cut at a word.
     */
    public static function excerpt(?string $html, int $length = self::DESCRIPTION_LENGTH): ?string
    {
        $text = html_entity_decode(strip_tags(str_replace('<', ' <', PageBlocks::html($html))), ENT_QUOTES | ENT_HTML5);
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        return $text === '' ? null : Str::limit($text, $length, '…', preserveWords: true);
    }

    /**
     * The first image of the page, in block order: an image block, the image of a text and image block, or an image
     * inside rich text (library images keep their URL there).
     */
    public function firstImageSrc(Page $page): ?string
    {
        foreach ($page->content ?? [] as $block) {
            $data = $block['data'];

            $src = match ($block['type']) {
                ImageBlock::NAME, TextImageBlock::NAME => ImageBlock::media($data['image_id'] ?? null)?->url,
                RichTextBlock::NAME => preg_match('/<img\b[^>]*\bsrc="([^"]+)"/i', (string) ($data['body'] ?? ''), $match)
                    ? html_entity_decode($match[1])
                    : null,
                default => null,
            };

            if (filled($src)) {
                return (string) $src;
            }
        }

        return null;
    }

    private function robots(bool $noindex, bool $nofollow): string
    {
        return ($noindex ? 'noindex' : 'index').', '.($nofollow ? 'nofollow' : 'follow');
    }

    private function imageUrl(mixed $mediaId): ?string
    {
        $media = filled($mediaId) ? Media::query()->find($mediaId) : null;

        return $media instanceof Media ? $this->absolute((string) $media->url) : null;
    }

    private function absoluteOrNull(?string $path): ?string
    {
        return $path === null ? null : $this->absolute($path);
    }

    /**
     * Absolute URL on APP_URL (set by the installer to the address the site was set up on).
     */
    private function absolute(string $path): string
    {
        $base = rtrim((string) config('app.url'), '/');

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return $base.'/'.ltrim($path, '/');
    }
}
