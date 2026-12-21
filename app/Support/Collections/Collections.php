<?php

namespace App\Support\Collections;

/**
 * The content types the Collection block can list.
 */
final class Collections
{
    /** @var list<class-string<CollectionSource>> */
    public const array SOURCES = [
        PartnersCollection::class,
    ];

    /**
     * @return array<string, string> key => label
     */
    public static function options(): array
    {
        return collect(self::SOURCES)->mapWithKeys(fn (string $source): array => [$source::key() => $source::label()])->all();
    }

    /**
     * @return class-string<CollectionSource>|null
     */
    public static function find(?string $key): ?string
    {
        return collect(self::SOURCES)->first(fn (string $source): bool => $source::key() === $key);
    }
}
