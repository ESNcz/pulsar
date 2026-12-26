<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Each collection chooses how the top of its entries' pages looks. Existing collections keep the look they have.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('collections', function (Blueprint $table) {
            // App\Enums\EntryLayout: standard, logo_banner or article.
            $table->string('layout', 20)->default('standard')->after('order_by');
        });
    }

    public function down(): void
    {
        Schema::table('collections', function (Blueprint $table) {
            $table->dropColumn('layout');
        });
    }
};
