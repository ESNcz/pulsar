<?php

namespace App\Support\Collections;

use Filament\Schemas\Components\Component;
use Illuminate\Database\Eloquent\Builder;

/**
 * A content type that pages can list with the Collection block (App\Filament\Blocks\CollectionBlock), e.g. partners.
 * Register new ones in Collections::SOURCES. Their options are stored in the block under the source's key, so
 * switching the source back and forth keeps them.
 */
interface CollectionSource
{
    /** Stored as the block's "source", e.g. "partners". */
    public static function key(): string;

    /** Shown in the block's source select, e.g. "Partners". */
    public static function label(): string;

    /**
     * Form fields of the source's options (names relative to the source's key).
     *
     * @return array<Component>
     */
    public static function optionsSchema(): array;

    /**
     * The items the block shows, in their order.
     *
     * @param  array<string, mixed>  $options
     * @return Builder<covariant \Illuminate\Database\Eloquent\Model>
     */
    public static function query(array $options): Builder;

    /**
     * Short summary of the options for the block's title, e.g. "ESNcard discounts".
     *
     * @param  array<string, mixed>  $options
     */
    public static function summary(array $options): string;
}
