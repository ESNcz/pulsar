<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The site navigation (one menu): each link leads to a page of the site or to an external URL and may sit under
     * another link, any depth. See App\Support\Navigation\MenuTree.
     */
    public function up(): void
    {
        Schema::create('menu_links', function (Blueprint $table) {
            $table->id();
            // App\Models\MenuLink moves children up a level before a link is deleted; the foreign key is the safety net.
            $table->foreignId('parent_id')->nullable()->constrained('menu_links')->nullOnDelete();
            // One link per page; deleting the page deletes its link (App\Models\Page).
            $table->foreignId('page_id')->nullable()->unique()->constrained('pages')->cascadeOnDelete();
            $table->string('url', 2048)->nullable();
            // Empty for a page = the page title.
            $table->string('label')->nullable();
            $table->boolean('new_tab')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->index(['parent_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_links');
    }
};
