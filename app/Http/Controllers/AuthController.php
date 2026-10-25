<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Inicio/cierre de sesión (RF-20, RNF-07, RNF-08).
 * CDU-01: verifica credenciales, bloquea tras intentos fallidos,
 * crea la sesión y registra el acceso.
 */
class AuthController extends Controller
{
    private const MAX_INTENTOS = 5;

    private const BLOQUEO_SEGUNDOS = 300; // 5 minutos

    public function loginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect('/');
        }

        return view('auth.login', ['titulo' => 'Iniciar sesión']);
    }

    public function login(Request $request): RedirectResponse
    {
        $usuario = trim((string) $request->input('usuario', ''));
        $clave = (string) $request->input('clave', '');

        // Bloqueo temporal tras varios intentos fallidos (CDU-01, flujo alternativo)
        $key = 'login|'.Str::lower($usuario).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, self::MAX_INTENTOS)) {
            $espera = (int) ceil(RateLimiter::availableIn($key) / 60);

            return redirect('/login')->with(
                'error',
                "Demasiados intentos fallidos. Espere {$espera} minuto(s) e intente de nuevo."
            );
        }

        // El guard busca por `usuario` y verifica `clave_hash` (ver App\Models\Usuario)
        if (! Auth::attempt(['usuario' => $usuario, 'password' => $clave, 'activo' => 1])) {
            RateLimiter::hit($key, self::BLOQUEO_SEGUNDOS);

            return redirect('/login')->with('error', 'Usuario o contraseña incorrectos.');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        $u = Auth::user();
        $u->marcarAcceso();

        // Registra la sesión activa en la tabla `sesiones` (RNF-08)
        DB::table('sesiones')->updateOrInsert(
            ['id' => $request->session()->getId()],
            [
                'usuario_id' => $u->id,
                'ip' => $request->ip(),
                'ultima_actividad' => now(),
            ]
        );

        return redirect('/')->with('ok', 'Bienvenido/a, '.$u->nombre.'.');
    }

    public function logout(Request $request): RedirectResponse
    {
        DB::table('sesiones')->where('id', $request->session()->getId())->delete();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('ok', 'Sesión cerrada correctamente.');
    }
}
