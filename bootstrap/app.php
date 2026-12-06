<?php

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
        // a year whose subscription is not paid becomes read-only for the office after the April grace period
        $middleware->web(append: [\App\Http\Middleware\EnsureYearSubscription::class]);
        // "Switch role": a division user working as a range - every change is logged, password change blocked
        $middleware->web(append: [\App\Http\Middleware\AuditRoleSwitch::class]);
        // any print page with ?format=pdf comes back as a PDF
        $middleware->web(append: [\App\Http\Middleware\PdfResponse::class]);
        // a voucher-scanner login can only use the scan page
        $middleware->web(append: [\App\Http\Middleware\ScannerOnly::class, \App\Http\Middleware\AcfOnly::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
