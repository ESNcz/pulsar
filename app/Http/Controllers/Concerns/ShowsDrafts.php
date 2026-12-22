<?php

namespace App\Http\Controllers\Concerns;

use App\Models\CollectionEntry;
use App\Models\Page;
use Symfony\Component\HttpFoundation\Response;

/**
 * Visitor pages of content with a draft status (pages, collection entries): a draft is a 404 for visitors; a logged-in admin
 * sees it as a preview (x-site.page shows the "Draft preview" bar), never indexed or cached.
 */
trait ShowsDrafts
{
    /**
     * @phpstan-assert Page|CollectionEntry $record
     */
    protected function abortUnlessVisible(Page|CollectionEntry|null $record): void
    {
        abort_if($record === null || (! $record->isPublished() && ! $this->isAdmin()), 404);
    }

    protected function isAdmin(): bool
    {
        return auth('pulsar')->check();
    }

    /**
     * @template T of Response
     *
     * @param  T  $response
     * @return T
     */
    protected function withPreviewHeaders(Response $response, bool $isPreview): Response
    {
        if ($isPreview) {
            $response->headers->set('X-Robots-Tag', 'noindex');
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
