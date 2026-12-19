<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // Media library item; the partner stays if the file is deleted.
            $table->foreignId('logo_id')->nullable()->constrained('curator')->nullOnDelete();
            $table->longText('description')->nullable();
            // [{label: "Website", url: "https://…"}]
            $table->json('links')->nullable();
            // Order set by drag and drop in the admin.
            $table->unsignedInteger('sort')->default(0)->index();
            $table->timestamps();
        });

        // A partner can be in several categories; deleting either side removes only the link.
        Schema::create('partner_partner_category', function (Blueprint $table) {
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->foreignId('partner_category_id')->constrained()->cascadeOnDelete();
            $table->primary(['partner_id', 'partner_category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_partner_category');
        Schema::dropIfExists('partners');
    }
};
