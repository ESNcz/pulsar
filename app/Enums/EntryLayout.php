<?php

namespace App\Enums;

use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * The top of an entry's page, chosen per collection; the entry's blocks follow it (resources/views/entries).
 */
enum EntryLayout: string implements HasDescription, HasLabel
{
    case Standard = 'standard';
    case LogoBanner = 'logo_banner';
    case Article = 'article';

    public function getLabel(): string
    {
        return match ($this) {
            self::Standard => 'Standard',
            self::LogoBanner => 'Logo banner',
            self::Article => 'Article',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Standard => 'Title, then the image next to the date, tags and summary.',
            self::LogoBanner => 'A dark blue band with the image on white, the title and tags. For partners.',
            self::Article => 'A large centred title with the date below. For news.',
        };
    }

    /**
     * The other layouts use the summary only for lists and search results.
     */
    public function showsSummary(): bool
    {
        return $this === self::Standard;
    }

    public function showsImage(): bool
    {
        return $this !== self::Article;
    }

    /**
     * The view of the page's top: entries/tops/standard, logo-banner or article.
     */
    public function view(): string
    {
        return 'entries.tops.'.str_replace('_', '-', $this->value);
    }
}
