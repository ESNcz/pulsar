<?php

use App\Http\Controllers\StyleguideController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// UI kit of the visitor site with sample data (docs/design-system.md); never in production.
if (app()->isLocal()) {
    Route::get('/styleguide', StyleguideController::class)->name('styleguide');
    Route::get('/styleguide/errors/{code}', [StyleguideController::class, 'error'])->whereNumber('code')->name('styleguide.error');
}
