<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Partners become the entries of a "Partners" collection at the same addresses (/partners/{slug}), their categories
 * its tags, and the Collection blocks that listed partners list that collection. Nothing happens on a site without
 * partners. The old partner tables stay untouched for one release as a safety net.
 *
 * Rolling back restores the blocks; the partners come back as they were before the move (from the old tables).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('partners')->exists() && ! DB::table('partner_categories')->exists() && ! $this->hasPartnerBlocks()) {
            return;
        }

        $collectionId = DB::table('collections')->insertGetId([
            'name' => 'Partners', 'prefix' => 'partners', 'order_by' => 'manual', ...$this->timestamps(),
        ]);

        $tagIds = [];

        foreach (DB::table('partner_categories')->orderBy('sort')->orderBy('id')->get() as $category) {
            $tagIds[(int) $category->id] = DB::table('collection_tags')->insertGetId([
                'collection_id' => $collectionId,
                'name' => $category->name,
                'sort' => $category->sort,
                'created_at' => $category->created_at,
                'updated_at' => $category->updated_at,
            ]);
        }

        foreach (DB::table('partners')->orderBy('id')->get() as $partner) {
            $entryId = DB::table('collection_entries')->insertGetId([
                'collection_id' => $collectionId,
                'title' => $partner->name,
                'slug' => $partner->slug,
                'status' => $partner->status,
                'image_id' => $partner->logo_id,
                'content' => json_encode($this->blocks($partner), JSON_THROW_ON_ERROR),
                'sort' => $partner->sort,
                'created_at' => $partner->created_at,
                'updated_at' => $partner->updated_at,
            ]);

            foreach (DB::table('partner_partner_category')->where('partner_id', $partner->id)->pluck('partner_category_id') as $categoryId) {
                DB::table('collection_entry_tag')->insert(['collection_entry_id' => $entryId, 'collection_tag_id' => $tagIds[(int) $categoryId]]);
            }
        }

        $this->changeCollectionBlocks(function (array $data) use ($collectionId, $tagIds): array {
            if (($data['source'] ?? null) !== 'partners') {
                return $data;
            }

            $options = (array) ($data['partners'] ?? []);

            return [
                'collection' => $collectionId,
                'tags' => $this->mapIds((array) ($options['categories'] ?? []), $tagIds),
                'template' => ($options['layout'] ?? null) === 'logos' ? 'logos' : 'cards',
                'per_page' => $data['per_page'] ?? 12,
                'paging' => $data['paging'] ?? 'pages',
            ];
        });
    }

    public function down(): void
    {
        $collectionId = DB::table('collections')->where('prefix', 'partners')->value('id');

        if ($collectionId === null) {
            return;
        }

        $categories = DB::table('partner_categories')->pluck('id', 'name');
        $categoryIds = DB::table('collection_tags')->where('collection_id', $collectionId)->pluck('name', 'id')
            ->map(fn (string $name): ?int => isset($categories[$name]) ? (int) $categories[$name] : null)
            ->filter()
            ->all();

        $this->changeCollectionBlocks(function (array $data) use ($collectionId, $categoryIds): array {
            if ((int) ($data['collection'] ?? 0) !== (int) $collectionId) {
                return $data;
            }

            return [
                'source' => 'partners',
                'partners' => [
                    'categories' => $this->mapIds((array) ($data['tags'] ?? []), $categoryIds),
                    'layout' => ($data['template'] ?? null) === 'logos' ? 'logos' : 'cards',
                ],
                'per_page' => $data['per_page'] ?? 12,
                'paging' => $data['paging'] ?? 'pages',
            ];
        });

        DB::table('collection_entries')->where('collection_id', $collectionId)->delete();
        DB::table('collections')->where('id', $collectionId)->delete();
    }

    /**
     * The description as a Rich text block, the links as a Buttons block.
     *
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    private function blocks(object $partner): array
    {
        $blocks = [];

        if (trim(strip_tags((string) $partner->description)) !== '') {
            $blocks[] = ['type' => 'rich_text', 'data' => ['body' => $partner->description]];
        }

        $links = collect((array) json_decode((string) $partner->links, true))
            ->filter(fn (mixed $link): bool => is_array($link) && filled($link['url'] ?? null))
            ->map(fn (array $link): array => ['label' => filled($link['label'] ?? null) ? $link['label'] : 'Website', 'url' => $link['url']])
            ->values()
            // As they looked before: the first one stands out.
            ->map(fn (array $link, int $index): array => [...$link, 'type' => $index === 0 ? 'solid' : 'outline'])
            ->all();

        if ($links !== []) {
            $blocks[] = ['type' => 'buttons', 'data' => ['buttons' => $links]];
        }

        return $blocks;
    }

    private function hasPartnerBlocks(): bool
    {
        foreach (DB::table('pages')->whereNotNull('content')->pluck('content') as $content) {
            foreach ((array) json_decode((string) $content, true) as $block) {
                if (($block['type'] ?? null) === 'collection' && ($block['data']['source'] ?? null) === 'partners') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Runs every Collection block of every page through $change; pages without a change are not written.
     *
     * @param  Closure(array<string, mixed>): array<string, mixed>  $change
     */
    private function changeCollectionBlocks(Closure $change): void
    {
        foreach (DB::table('pages')->whereNotNull('content')->orderBy('id')->get(['id', 'content']) as $page) {
            $blocks = (array) json_decode((string) $page->content, true);
            $changed = array_map(fn (array $block): array => ($block['type'] ?? null) === 'collection'
                ? [...$block, 'data' => $change((array) ($block['data'] ?? []))]
                : $block, $blocks);

            if ($changed !== $blocks) {
                DB::table('pages')->where('id', $page->id)->update(['content' => json_encode($changed, JSON_THROW_ON_ERROR)]);
            }
        }
    }

    /**
     * @param  array<mixed>  $ids
     * @param  array<int, int>  $map  old id => new id
     * @return list<int>
     */
    private function mapIds(array $ids, array $map): array
    {
        return collect($ids)->map(fn (mixed $id): ?int => $map[(int) $id] ?? null)->filter()->values()->all();
    }

    /**
     * @return array{created_at: string, updated_at: string}
     */
    private function timestamps(): array
    {
        $now = now()->toDateTimeString();

        return ['created_at' => $now, 'updated_at' => $now];
    }
};
