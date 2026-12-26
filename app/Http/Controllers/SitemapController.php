<?php

namespace App\Http\Controllers;

use App\Models\CollectionEntry;
use App\Models\Page;
use App\Support\Seo\PageSeo;
use Illuminate\Http\Response;

/**
 * For search engines: /sitemap.xml lists every published page and collection entry that may be indexed, and
 * /robots.txt says where the sitemap is (it needs the full address, so it cannot be a file).
 */
class SitemapController extends Controller
{
    public function sitemap(PageSeo $seo): Response
    {
        $pages = Page::query()->published()->orderBy('slug')->get(['id', 'slug', 'seo', 'updated_at']);
        $entries = CollectionEntry::query()
            ->published()
            ->with('collection:id,prefix')
            ->orderBy('collection_id')
            ->orderBy('slug')
            ->get(['id', 'collection_id', 'slug', 'seo', 'updated_at']);

        $urls = $pages->toBase()->concat($entries)
            ->reject(fn (Page|CollectionEntry $page): bool => $seo->isNoindex($page))
            ->map(fn (Page|CollectionEntry $page): array => [
                'loc' => $seo->canonical($page),
                'lastmod' => $page->updated_at?->toAtomString(),
            ]);

        return response()->view('seo.sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(PageSeo $seo): Response
    {
        return response("User-agent: *\nDisallow:\n\nSitemap: {$seo->absolute('sitemap.xml')}\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
