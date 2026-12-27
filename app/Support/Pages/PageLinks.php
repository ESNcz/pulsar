<?php

namespace App\Support\Pages;

use App\Models\CollectionEntry;
use App\Models\Page;
use App\Support\Navigation\Homepage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Links picked in the admin (App\Filament\Forms\LinkSelect). A page or a collection entry is stored as a reference
 * ("page:7", "entry:12"), so the link follows when its address changes; anything else as typed (https://, mailto:,
 * tel: or /path).
 */
class PageLinks
{
    /** An address stored as typed. */
    public const string ADDRESS_PATTERN = '#^(https?://|mailto:|tel:|/)#i';

    private const string REFERENCE_PATTERN = '/^(page|entry):(\d+)$/';

    private const int MAX_LENGTH = 2048;

    /** Per kind, in the list before searching and in the results. */
    private const int LIMIT = 50;

    /**
     * The blocks with every reference (keys "link" and "url") replaced by its address; null when the page or entry was
     * deleted or is a draft.
     *
     * @param  array<int|string, mixed>  $blocks
     * @return array<int|string, mixed>
     */
    public static function resolve(array $blocks): array
    {
        $ids = ['page' => [], 'entry' => []];
        array_walk_recursive($blocks, function (mixed $value, int|string $key) use (&$ids): void {
            if ($reference = self::reference($value, $key)) {
                $ids[$reference[0]][] = $reference[1];
            }
        });

        if ($ids['page'] === [] && $ids['entry'] === []) {
            return $blocks;
        }

        $paths = [];
        foreach ($ids['page'] === [] ? [] : Page::query()->whereKey($ids['page'])->published()->get(['id', 'slug']) as $page) {
            $paths['page:'.$page->id] = self::path($page);
        }
        foreach ($ids['entry'] === [] ? [] : CollectionEntry::query()->with('collection')->whereKey($ids['entry'])->published()->get(['id', 'slug', 'collection_id']) as $entry) {
            $paths['entry:'.$entry->id] = self::path($entry);
        }

        array_walk_recursive($blocks, function (mixed &$value, int|string $key) use ($paths): void {
            if (self::reference($value, $key)) {
                $value = $paths[$value] ?? null;
            }
        });

        return $blocks;
    }

    /**
     * Pages and entries for the select, grouped: "Pages", then each collection by name. Drafts are marked.
     *
     * @return array<string, array<string, string>>
     */
    public static function options(string $search = ''): array
    {
        $search = trim($search);
        $term = trim($search, '/');
        [$prefix, $slug] = str_contains($term, '/') ? explode('/', $term, 2) : [null, $term];
        $groups = [];

        $pages = Page::query()
            ->when($term !== '', fn (Builder $query) => $query->where(fn (Builder $any) => $any->whereLike('title', "%{$term}%")->orWhereLike('slug', "%{$term}%")))
            ->orderBy('title')
            ->limit(self::LIMIT)
            ->get(['id', 'title', 'slug', 'status']);

        foreach ($pages as $page) {
            $groups['Pages']['page:'.$page->id] = self::describe($page);
        }

        $entries = CollectionEntry::query()
            ->with('collection')
            ->when($prefix !== null, fn (Builder $query) => $query
                ->whereLike('slug', "%{$slug}%")
                ->whereHas('collection', fn (Builder $collection) => $collection->whereLike('prefix', "%{$prefix}")))
            ->when($prefix === null && $term !== '', fn (Builder $query) => $query->where(fn (Builder $any) => $any
                ->whereLike('title', "%{$term}%")
                ->orWhereLike('slug', "%{$term}%")
                ->orWhereHas('collection', fn (Builder $collection) => $collection->whereLike('name', "%{$term}%")->orWhereLike('prefix', "%{$term}%"))))
            ->latest('id')
            ->limit(self::LIMIT)
            ->get(['id', 'title', 'slug', 'status', 'collection_id'])
            ->sortBy(fn (CollectionEntry $entry): string => Str::lower($entry->collection->name.' '.$entry->title));

        foreach ($entries as $entry) {
            $groups[$entry->collection->name]['entry:'.$entry->id] = self::describe($entry);
        }

        // A typed path is only offered when no page or entry has it, e.g. "/partners#food".
        $address = self::address($search);
        if ($address !== null && ($groups === [] || ! str_starts_with($address, '/'))) {
            $groups = ['Use this address' => [$address => $address]] + $groups;
        }

        return $groups;
    }

    /**
     * What the select shows for a stored link; null when it is not a valid one (or its page was deleted).
     */
    public static function label(mixed $link): ?string
    {
        if ($reference = self::reference($link)) {
            $record = $reference[0] === 'page'
                ? Page::query()->find($reference[1])
                : CollectionEntry::query()->with('collection')->find($reference[1]);

            return $record === null ? null : self::describe($record);
        }

        return is_string($link) && Str::length($link) <= self::MAX_LENGTH && preg_match(self::ADDRESS_PATTERN, $link) === 1 ? $link : null;
    }

    /**
     * "Time Travels (/partners/time-travels)"
     */
    private static function describe(Page|CollectionEntry $record): string
    {
        return $record->title.' ('.self::path($record).')'.($record->isPublished() ? '' : ' – draft');
    }

    private static function path(Page|CollectionEntry $record): string
    {
        return match (true) {
            $record instanceof CollectionEntry => '/'.$record->path(),
            Homepage::current()->is($record) => '/',
            default => '/'.$record->slug,
        };
    }

    /**
     * What was typed as an address: "esncard.org" becomes https://esncard.org, an email address a mailto: link.
     */
    private static function address(string $typed): ?string
    {
        $address = match (true) {
            filter_var($typed, FILTER_VALIDATE_EMAIL) !== false => 'mailto:'.$typed,
            preg_match('~^[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z]{2,}([/?#]\S*)?$~i', $typed) === 1 => 'https://'.$typed,
            default => $typed,
        };

        // "https://" alone is still being typed.
        return preg_match('~^(https?://|mailto:|tel:|/)\S+$~i', $address) === 1 ? self::label($address) : null;
    }

    /**
     * @return array{'page'|'entry', int}|null
     */
    private static function reference(mixed $value, int|string $key = 'link'): ?array
    {
        return in_array($key, ['link', 'url'], true) && is_string($value) && preg_match(self::REFERENCE_PATTERN, $value, $match) === 1
            ? [$match[1] === 'page' ? 'page' : 'entry', (int) $match[2]]
            : null;
    }
}
