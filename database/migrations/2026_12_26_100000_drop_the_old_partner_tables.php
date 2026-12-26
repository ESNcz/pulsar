<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Partners are a collection since 0.4.2 (2026_12_22_100001_move_partners_to_a_collection), their old tables are unused.
 *
 * Rolling back creates the tables again, but empty: the old partners are only in a backup made before this migration.
 */
return new class extends Migration
{
    /** The migrations that made the tables, in order. */
    private const array CREATED_BY = [
        '2026_12_19_192143_create_partner_categories_table',
        '2026_12_19_192144_create_partners_table',
        '2026_12_21_185025_add_slug_to_partners_table',
        '2026_12_21_185504_add_status_to_partners_table',
    ];

    public function up(): void
    {
        Schema::dropIfExists('partner_partner_category');
        Schema::dropIfExists('partners');
        Schema::dropIfExists('partner_categories');
    }

    public function down(): void
    {
        foreach (self::CREATED_BY as $migration) {
            (require __DIR__."/{$migration}.php")->up();
        }
    }
};
