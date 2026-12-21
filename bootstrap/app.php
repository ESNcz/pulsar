<?php

use App\Exceptions\Handler;
use App\Http\Controllers\HealthController;
use App\Support\SiteLayout;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        then: function (): void {
            // Outside the "web" group: no session or cookies for monitoring calls.
            Route::get('/health', HealthController::class)->name('health');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })
    // One page for all 4xx and one for all 5xx errors (resources/views/errors).
    ->withSingletons([ExceptionHandler::class => Handler::class])
    ->create();

// Release layout (site/releases/<version>): .env and storage/ live in site/shared – see App\Support\SiteLayout.
(new SiteLayout($app->basePath()))->apply($app);

return $app;
