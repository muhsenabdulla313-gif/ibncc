<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\EnsureApproved;
use App\Http\Middleware\EnsureRole;


return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
->withMiddleware(function (Middleware $middleware) {
    $middleware->alias([
        'role'     => EnsureRole::class,
        'approved' => EnsureApproved::class,
    ]);

    $middleware->redirectGuestsTo(function ($request) {
        if ($request->is('admin') || $request->is('admin/*')) {
            return route('admin.login');
        }
        if ($request->is('staff') || $request->is('staff/*')) {
            return route('admin.login', ['tab' => 'staff']);
        }
        return url('/');
    });
})
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
