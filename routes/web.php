<?php

use App\Http\Controllers\CollectionEntryController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StyleguideController;
use App\Http\Middleware\HideFromSearchEngines;
use App\Http\Middleware\RedirectIfNotInstalled;
use App\Models\Page;
use Illuminate\Support\Facades\Route;

// UI kit of the visitor site with sample data (docs/design-system.md): open to anyone, but not for search engines.
Route::middleware([RedirectIfNotInstalled::class, HideFromSearchEngines::class])->group(function (): void {
    Route::get('/styleguide', StyleguideController::class)->name('styleguide');
    Route::get('/styleguide/custom-html', [StyleguideController::class, 'customHtml'])->name('styleguide.html');
    Route::get('/styleguide/errors/{code}', [StyleguideController::class, 'error'])->whereNumber('code')->name('styleguide.error');
});

// Visitor pages (docs/content.md). Slugs: lowercase letters, numbers and dashes, never a reserved one.
Route::middleware(RedirectIfNotInstalled::class)->group(function (): void {
    Route::get('/', [PageController::class, 'home'])->name('home');
    Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
    Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
    Route::get('/{slug}', [PageController::class, 'show'])
        ->where('slug', '(?!(?:'.implode('|', Page::RESERVED_SLUGS).')$)[a-z0-9]+(?:-[a-z0-9]+)*')
        ->name('page');
    // Entries of the collections made in the admin, e.g. /partners/time-travels.
    Route::get('/{prefix}/{slug}', CollectionEntryController::class)
        ->where('prefix', '(?!(?:'.implode('|', Page::RESERVED_SLUGS).')/)[a-z0-9]+(?:-[a-z0-9]+)*')
        ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
        ->name('entry');
});
