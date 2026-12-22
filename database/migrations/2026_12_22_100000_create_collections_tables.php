<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Collections made in the admin (Partners, Board, News …): their entries, built from page blocks, and their tags.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collections', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            // First part of the entries' address: /{prefix}/{slug}.
            $table->string('prefix', 100)->unique();
            // App\Enums\CollectionOrder: manual (collection_entries.sort), date (newest first) or title (A to Z).
            $table->string('order_by', 20)->default('manual');
            $table->timestamps();
        });

        Schema::create('collection_entries', function (Blueprint $table) {
            $table->id();
            // Only an empty collection can be deleted.
            $table->foreignId('collection_id')->constrained('collections')->restrictOnDelete();
            $table->string('title');
            $table->boolean('show_title')->default(true);
            $table->string('slug');
            $table->string('status', 20)->default('draft')->index();
            // Media library item; the entry stays if the file is deleted.
            $table->foreignId('image_id')->nullable()->constrained('curator')->nullOnDelete();
            $table->text('summary')->nullable();
            $table->date('date')->nullable();
            // Page blocks and SEO overrides, as in the pages table.
            $table->json('content')->nullable();
            $table->json('seo')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
            $table->unique(['collection_id', 'slug']);
            $table->index(['collection_id', 'sort']);
            $table->index(['collection_id', 'date']);
        });

        Schema::create('collection_tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collection_id')->constrained('collections')->cascadeOnDelete();
            $table->string('name', 100);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
            $table->unique(['collection_id', 'name']);
        });

        Schema::create('collection_entry_tag', function (Blueprint $table) {
            $table->foreignId('collection_entry_id')->constrained('collection_entries')->cascadeOnDelete();
            $table->foreignId('collection_tag_id')->constrained('collection_tags')->cascadeOnDelete();
            $table->primary(['collection_entry_id', 'collection_tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_entry_tag');
        Schema::dropIfExists('collection_tags');
        Schema::dropIfExists('collection_entries');
        Schema::dropIfExists('collections');
    }
};
