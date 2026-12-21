<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ShowsDrafts;
use App\Models\Partner;
use App\Support\Seo\PageSeo;
use Illuminate\Http\Response;

/**
 * A partner's own page (/partners/{slug}); lists of partners are Collection blocks on pages. Drafts: see ShowsDrafts.
 */
class PartnerController extends Controller
{
    use ShowsDrafts;

    public function __invoke(string $slug, PageSeo $seo): Response
    {
        $partner = Partner::query()->with(['logo', 'categories'])->where('slug', $slug)->first();

        $this->abortUnlessVisible($partner);

        return $this->withPreviewHeaders(response()->view('partners.show', [
            'partner' => $partner,
            'seo' => $seo->forPartner($partner),
            'isPreview' => ! $partner->isPublished(),
            'editUrl' => $this->isAdmin() ? route('filament.admin.resources.partners.edit', $partner) : null,
        ]), ! $partner->isPublished());
    }
}
