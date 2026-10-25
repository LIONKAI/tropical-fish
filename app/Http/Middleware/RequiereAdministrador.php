<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exige rol "administrador" (CDU-02). El vendedor recibe error 403.
 * Se aplica como middleware 'admin' sobre el grupo de rutas protegidas.
 */
class RequiereAdministrador
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->rol !== 'administrador') {
            abort(403);
        }

        return $next($request);
    }
}
