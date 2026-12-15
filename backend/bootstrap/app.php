<?php

use App\Http\Controllers\MetricsController;
use App\Http\Middleware\AddRequestContext;
use App\Http\Middleware\ForceJsonResponse;
use App\Http\Middleware\RecordHttpMetrics;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // /metrics sits outside the web and api groups: no session, no throttle.
        then: function () {
            Route::get('/metrics', MetricsController::class)->name('metrics');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // The API sits behind the Nginx proxy of the frontend container.
        $middleware->trustProxies(at: '*');

        // Every log line of a request shares the same request_id, method, and path.
        $middleware->append(AddRequestContext::class);

        // Count every request and its duration for Prometheus.
        $middleware->append(RecordHttpMetrics::class);

        // Every /api request is treated as JSON, even without an Accept header.
        $middleware->api(prepend: [
            ForceJsonResponse::class,
        ]);

        $middleware->throttleApi();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // 401, 404, 422, 500 on /api/* are always rendered as JSON.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );

        // Hide internal model class names from "not found" responses.
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Data tidak ditemukan.'], 404);
            }
        });
    })->create();
