<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Registra la actividad de la sesión autenticada en la tabla `sesiones`
 * (RNF-08): el administrador puede consultar las sesiones activas.
 */
class RegistrarSesionDb
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()) {
            DB::table('sesiones')->updateOrInsert(
                ['id' => $request->session()->getId()],
                [
                    'usuario_id' => $request->user()->id,
                    'ip' => $request->ip(),
                    'ultima_actividad' => now(),
                ]
            );
        }

        return $next($request);
    }
}
