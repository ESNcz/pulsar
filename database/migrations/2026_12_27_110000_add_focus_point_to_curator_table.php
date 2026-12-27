<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The spot of a photo that stays visible when a page cuts it to a shape, e.g. a face.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('curator', function (Blueprint $table) {
            // "x,y" in percent from the top left, e.g. "50,20"; null = the middle.
            $table->string('focus_point', 7)->nullable()->after('height');
        });
    }

    public function down(): void
    {
        Schema::table('curator', function (Blueprint $table) {
            $table->dropColumn('focus_point');
        });
    }
};
