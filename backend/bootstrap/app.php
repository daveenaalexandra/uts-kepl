<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::get('/health', \App\Http\Controllers\HealthController::class);
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Validasi gagal -> WARNING. Hanya NAMA field, bukan nilainya.
        $exceptions->render(function (ValidationException $e, Request $request) {
            Log::warning('validation.failed', [
                'actor' => $request->user()?->id ? 'user:'.$request->user()->id : 'guest',
                'action' => $request->method().' /'.ltrim($request->path(), '/'),
                'reason' => 'validation_failed',
                'invalid_fields' => array_keys($e->errors()),
            ]);
            return null; // tetap 422 bawaan Laravel
        });

        // DB gagal -> ERROR. Pesan asli tidak dicatat karena memuat SQL + nilai.
        $exceptions->report(function (QueryException $e) {
            Log::error('db.query_failed', [
                'actor' => 'system',
                'action' => 'database_query',
                'reason' => 'sqlstate '.($e->errorInfo[0] ?? 'unknown'),
            ]);
        })->stop();
    })->create();