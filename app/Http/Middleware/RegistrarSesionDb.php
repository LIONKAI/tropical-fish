<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Registra la actividad de la sesión autenticada en la tabla `sesiones`
 * (RNF-08, esquema v3): el administrador puede consultar las sesiones activas.
 */
class RegistrarSesionDb
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()) {
            DB::table('sesiones')->updateOrInsert(
                ['id_sesion' => $request->session()->getId()],
                [
                    'id_usuario' => $request->user()->id_usuario,
                    'ip' => $request->ip(),
                    'user_agent' => substr((string) $request->userAgent(), 0, 255),
                    'ultima_actividad' => now(),
                    'activa' => 1,
                ]
            );
        }

        return $next($request);
    }
}
