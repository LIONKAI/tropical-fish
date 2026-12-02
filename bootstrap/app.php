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
        $middleware->alias([
            'rol' => \App\Http\Middleware\RoleMiddleware::class,
        ]);

        $middleware->redirectUsersTo('/inicio');

        // HU-02: expulsa al instante a un usuario desactivado con sesión abierta
        $middleware->appendToGroup('web', \App\Http\Middleware\VerificarCuentaActiva::class);

        // Las contraseñas no se recortan: un espacio cuenta y la política lo rechaza
        $middleware->trimStrings(except: ['password', 'password_confirmation', 'current_password']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Nunca devolver contraseñas al formulario tras un error de validación
        $exceptions->dontFlash(['password', 'password_confirmation', 'current_password']);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
