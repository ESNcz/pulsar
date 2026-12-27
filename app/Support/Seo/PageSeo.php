<?php

namespace App\Support\Seo;

use App\Filament\Blocks\HtmlBlock;
use App\Filament\Blocks\ImageBlock;
use App\Filament\Blocks\RichTextBlock;
use App\Models\CollectionEntry;
use App\Models\Media;
use App\Models\Page;
use App\Support\Navigation\Homepage;
use App\Support\Organisation;
use App\Support\Pages\PageBlocks;
use App\Support\SiteSettings;
use Illuminate\Support\Str;

/**
 * Final meta tags for a page or a collection entry. Each value comes from the first of:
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
    public function for(Page|CollectionEntry $page): array
    {
        $site = $this->settings->group('seo');

        $image = $this->imageUrl($page->seoValue('image_id'))
            ?? $this->absoluteOrNull($page instanceof CollectionEntry ? $page->image?->url : null)
            ?? $this->absoluteOrNull($this->firstImageSrc($page))
            ?? $this->imageUrl($site['image_id'] ?? null);
        $logo = $image === null ? $this->organisation->logoUrl() : null;

        return [
            'title' => $page->seoValue('title') ?? $page->title.' | '.$this->organisation->name(),
            'description' => $page->seoValue('description') ?? $this->describe($page) ?? ($site['description'] ?? null),
            'keywords' => $page->seoValue('keywords') ?? ($site['keywords'] ?? null),
            'robots' => $this->robots(
                noindex: $this->isNoindex($page),
                nofollow: (bool) $page->seoValue('nofollow') || (bool) ($site['nofollow'] ?? false),
            ),
            'canonical' => $this->canonical($page),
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
     * Kept out of search results, by the page itself or for the whole site (Settings → SEO).
     */
    public function isNoindex(Page|CollectionEntry $page): bool
    {
        return (bool) $page->seoValue('noindex') || (bool) ($this->settings->group('seo')['noindex'] ?? false);
    }

    public function canonical(Page|CollectionEntry $page): string
    {
        return $this->absolute($this->path($page));
    }

    /**
     * An entry's summary, else the first ~160 characters of the text, tags stripped, cut at a word.
     */
    public function describe(Page|CollectionEntry $page): ?string
    {
        return $page instanceof CollectionEntry ? $page->excerpt() : self::excerpt($page->contentHtml());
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
     * The first image of the page, in block order: an image block, the image of a text and image block or a banner, or an image
     * inside rich text (library images keep their URL there). Deleted images are skipped.
     */
    public function firstImageSrc(Page|CollectionEntry $page): ?string
    {
        foreach ($page->content ?? [] as $block) {
            $data = $block['data'];

            $src = match ($block['type']) {
                RichTextBlock::NAME => $this->firstImageIn((string) ($data['body'] ?? '')),
                HtmlBlock::NAME => $this->firstImageIn(PageBlocks::html(is_string($data['html'] ?? null) ? $data['html'] : null)),
                default => collect(PageBlocks::mediaIds($data))->map(fn (int $id): ?string => ImageBlock::media($id)?->url)->first(fn (?string $url): bool => filled($url)),
            };

            if (filled($src)) {
                return (string) $src;
            }
        }

        return null;
    }

    private function firstImageIn(string $html): ?string
    {
        return collect(PageBlocks::imageSources($html))->first(fn (string $src): bool => ! PageBlocks::isDeletedImage($src));
    }

    /**
     * The homepage's address is "/" (its own slug redirects there).
     */
    private function path(Page|CollectionEntry $page): string
    {
        return match (true) {
            $page instanceof CollectionEntry => $page->path(),
            Homepage::current()->is($page) => '/',
            default => $page->slug,
        };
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
    public function absolute(string $path): string
    {
        $base = rtrim((string) config('app.url'), '/');

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return $base.'/'.ltrim($path, '/');
    }
}
