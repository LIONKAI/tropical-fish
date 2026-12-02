<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * HU-02: un usuario desactivado no puede seguir usando el sistema.
 * Si el administrador lo desactiva mientras tiene la sesión abierta
 * (o entra con "Recordarme"), se le cierra la sesión en su siguiente clic.
 */
class VerificarCuentaActiva
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario && ! $usuario->estaActivo()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Tu cuenta fue desactivada. Contacta al administrador.');
        }

        return $next($request);
    }
}
