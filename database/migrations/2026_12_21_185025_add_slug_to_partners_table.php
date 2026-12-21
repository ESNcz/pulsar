<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Every partner gets its own page at /partners/{slug}. Existing partners get a slug from their name
 * ("time-travels", then "time-travels-2" …).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            $table->string('slug')->nullable()->after('name');
        });

        $taken = [];

        foreach (DB::table('partners')->orderBy('id')->get(['id', 'name']) as $partner) {
            $base = Str::slug((string) $partner->name) ?: 'partner';
            $slug = $base;

            for ($number = 2; in_array($slug, $taken, true); $number++) {
                $slug = $base.'-'.$number;
            }

            $taken[] = $slug;
            DB::table('partners')->where('id', $partner->id)->update(['slug' => $slug]);
        }

        Schema::table('partners', function (Blueprint $table) {
            $table->string('slug')->nullable(false)->change();
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
