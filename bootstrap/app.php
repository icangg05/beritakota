<?php

use App\Http\Middleware\NoIndex;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'noindex' => NoIndex::class,
        ]);

        // Tamu yang membuka halaman admin diarahkan ke login admin,
        // dan admin yang sudah login tidak perlu melihat form login lagi.
        $middleware->redirectGuestsTo(fn () => route('admin.login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            // wp-json: REST API yang meniru WordPress (ApiWordpressController); galatnya selalu JSON.
            fn (Request $request) => $request->is('api/*', 'wp-json', 'wp-json/*') || $request->expectsJson(),
        );
    })->create();
