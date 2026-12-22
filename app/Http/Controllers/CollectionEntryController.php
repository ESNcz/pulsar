<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ShowsDrafts;
use App\Models\CollectionEntry;
use App\Support\Pages\PageBlocks;
use App\Support\Seo\PageSeo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The page of a collection's entry (/{prefix}/{slug}); lists of entries are Collection blocks on pages. Drafts: see
 * ShowsDrafts.
 */
class CollectionEntryController extends Controller
{
    use ShowsDrafts;

    public function __invoke(Request $request, string $prefix, string $slug, PageSeo $seo, PageBlocks $blocks): Response
    {
        $entry = CollectionEntry::query()
            ->with(['collection', 'image', 'tags'])
            ->whereHas('collection', fn (Builder $query) => $query->where('prefix', $prefix))
            ->where('slug', $slug)
            ->first();

        $this->abortUnlessVisible($entry);

        return $this->withPreviewHeaders(response()->view('entries.show', [
            'entry' => $entry,
            'seo' => $seo->for($entry),
            'blocks' => $blocks->for($entry, $request),
            'isPreview' => ! $entry->isPublished(),
            'editUrl' => $this->isAdmin()
                ? route('filament.admin.resources.collections.entries.edit', ['collection' => $entry->collection_id, 'record' => $entry])
                : null,
        ]), ! $entry->isPublished());
    }
}
