<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ShowsDrafts;
use App\Models\Page;
use App\Support\Navigation\Homepage;
use App\Support\Pages\PageBlocks;
use App\Support\Seo\PageSeo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Blade;

/**
 * Pages for visitors: the homepage at "/" and every page at "/{slug}". Drafts: see ShowsDrafts.
 */
class PageController extends Controller
{
    use ShowsDrafts;

    public function __construct(private readonly PageSeo $seo, private readonly PageBlocks $blocks) {}

    public function home(Request $request): Response
    {
        $page = Homepage::current()->page();

        // No homepage chosen yet (Settings → Navigation): the site frame alone – navigation and footer.
        if ($page === null || (! $page->isPublished() && ! $this->isAdmin())) {
            return response(Blade::render('<x-site.layout />'))->header('X-Robots-Tag', 'noindex');
        }

        return $this->render($page, $request, isHomepage: true);
    }

    public function show(Request $request, string $slug): Response|RedirectResponse
    {
        $page = Page::query()->where('slug', $slug)->first();

        $this->abortUnlessVisible($page);

        // One address per page: the homepage lives at "/".
        if (Homepage::current()->is($page)) {
            return redirect('/', 301);
        }

        return $this->render($page, $request, isHomepage: false);
    }

    private function render(Page $page, Request $request, bool $isHomepage): Response
    {
        return $this->withPreviewHeaders(response()->view('pages.show', [
            'page' => $page,
            'seo' => $this->seo->for($page),
            'blocks' => $this->blocks->for($page, $request),
            'isHomepage' => $isHomepage,
            'isPreview' => ! $page->isPublished(),
            'editUrl' => $this->isAdmin() ? route('filament.admin.resources.pages.edit', $page) : null,
        ]), ! $page->isPublished());
    }
}
