<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectUsersTo('/kelas');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (\Symfony\Component\HttpFoundation\Response $response) {
            if (!request()->is('api/catalog/v1/*')) {
                return $response;
            }
            $status = $response->getStatusCode();
            [$code, $message] = match ($status) {
                404 => ['not_found', 'Konten publik tidak tersedia.'],
                429 => ['rate_limited', 'Terlalu banyak permintaan.'],
                default => ['catalog_error', 'Permintaan katalog gagal.'],
            };

            return response()->json(['error' => compact('code', 'message')], $status,
                $response->headers->has('Retry-After') ? ['Retry-After' => $response->headers->get('Retry-After')] : []);
        });
        $exceptions->shouldRenderJsonWhen(fn (Request $request, Throwable $error): bool => $request->is('api/*') || $request->expectsJson());
    })->create();
