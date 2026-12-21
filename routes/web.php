<?php

use App\Http\Controllers\PageController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\StyleguideController;
use App\Http\Middleware\AdminOrLocal;
use App\Http\Middleware\RedirectIfNotInstalled;
use App\Models\Page;
use Illuminate\Support\Facades\Route;

// UI kit of the visitor site with sample data (docs/design-system.md): locally, or for a logged-in admin.
Route::middleware(AdminOrLocal::class)->group(function (): void {
    Route::get('/styleguide', StyleguideController::class)->name('styleguide');
    Route::get('/styleguide/errors/{code}', [StyleguideController::class, 'error'])->whereNumber('code')->name('styleguide.error');
});

// Visitor pages (docs/content.md). Slugs: lowercase letters, numbers and dashes, never a reserved one.
Route::middleware(RedirectIfNotInstalled::class)->group(function (): void {
    Route::get('/', [PageController::class, 'home'])->name('home');
    Route::get('/partners/{slug}', PartnerController::class)->name('partner');
    Route::get('/{slug}', [PageController::class, 'show'])
        ->where('slug', '(?!(?:'.implode('|', Page::RESERVED_SLUGS).')$)[a-z0-9]+(?:-[a-z0-9]+)*')
        ->name('page');
});
