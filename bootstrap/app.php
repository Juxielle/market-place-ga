<?php

use App\Http\Middleware\EnsureClientAccount;
use App\Http\Middleware\ResponseSecurity;
use App\Http\Middleware\RestrictSuspendedAccount;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'client.account' => EnsureClientAccount::class,
        ]);
        $middleware->prepend(ResponseSecurity::class);
        $middleware->web(append: [RestrictSuspendedAccount::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['whatsapp_number', 'owner_name', 'owner_contact', 'proof_reference', 'verification_reference']);
        $exceptions->shouldRenderJsonWhen(fn ($request, $exception) => $request->is('api/*') || $request->expectsJson());
    })->create();
