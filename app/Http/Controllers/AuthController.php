<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Inicio/cierre de sesión y recuperación de clave
 * (RF-20, RNF-07, RNF-08, esquema v3).
 * El bloqueo temporal vive en usuarios.intentos_fallidos / bloqueado_hasta.
 */
class AuthController extends Controller
{
    private const MAX_INTENTOS = 5;

    private const BLOQUEO_MINUTOS = 5;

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
        $recordar = $request->boolean('recordarme');

        $u = Usuario::buscarPorUsuario($usuario);
        if ($u?->estaBloqueado()) {
            $min = (int) ceil($u->bloqueado_hasta->diffInSeconds(now()) / 60);

            return redirect('/login')->with(
                'error',
                "La cuenta está bloqueada temporalmente. Intente de nuevo en {$min} minuto(s)."
            );
        }

        // El guard busca por `usuario` y verifica `password_hash` (ver App\Models\Usuario)
        if (! Auth::attempt(['usuario' => $usuario, 'password' => $clave, 'activo' => 1])) {
            if ($u) {
                $u->registrarFallo(self::MAX_INTENTOS, self::BLOQUEO_MINUTOS);
            }

            return redirect('/login')->with('error', 'Usuario o contraseña incorrectos.');
        }

        // "Recordarme": la cookie de sesión dura 30 días en este dispositivo
        if ($recordar) {
            config(['session.lifetime' => 43200]);
        }
        $request->session()->regenerate();

        $u = Auth::user();
        $u->registrarAcceso();

        // Registra la sesión activa en la tabla `sesiones` (RNF-08)
        DB::table('sesiones')->updateOrInsert(
            ['id_sesion' => $request->session()->getId()],
            [
                'id_usuario' => $u->id_usuario,
                'ip' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 255),
                'ultima_actividad' => now(),
                'activa' => 1,
            ]
        );

        return redirect('/')->with('ok', 'Bienvenido/a, '.$u->nombre_completo.'.');
    }

    /** Formulario de recuperación de clave (mockup: solicitud al administrador). */
    public function recuperarForm(): View
    {
        return view('auth.recuperar', ['titulo' => 'Recuperar contraseña']);
    }

    /**
     * Registra la solicitud de restablecimiento; el administrador la ve
     * en Usuarios y asigna una clave temporal (no hay tabla dedicada en v3:
     * se guarda en storage/app/solicitudes_clave.json y en el log).
     */
    public function recuperar(Request $request): RedirectResponse
    {
        $usuario = trim((string) $request->input('usuario', ''));
        if ($usuario === '') {
            return redirect('/recuperar-clave')->with('error', 'Ingrese su nombre de usuario.');
        }

        if (Usuario::buscarPorUsuario($usuario)) {
            $archivo = 'solicitudes_clave.json';
            $pendientes = Storage::exists($archivo)
                ? (json_decode(Storage::get($archivo), true) ?: [])
                : [];
            $pendientes[] = ['usuario' => $usuario, 'fecha' => now()->toDateTimeString()];
            Storage::put($archivo, json_encode($pendientes, JSON_PRETTY_PRINT));
            Log::info("Solicitud de restablecimiento de clave: {$usuario}");
        }

        // Mismo mensaje exista o no el usuario (no revela cuentas)
        return redirect('/recuperar-clave')->with(
            'ok',
            'Solicitud enviada. El administrador revisará su cuenta y le asignará una nueva clave.'
        );
    }

    /** Solicitudes de clave pendientes (badge del panel de usuarios). */
    public static function solicitudesClave(): array
    {
        $archivo = 'solicitudes_clave.json';
        if (! Storage::exists($archivo)) {
            return [];
        }

        return json_decode(Storage::get($archivo), true) ?: [];
    }

    /** Quita al usuario de la lista de solicitudes pendientes (al restablecer). */
    public static function descartarSolicitud(string $usuario): void
    {
        $archivo = 'solicitudes_clave.json';
        if (! Storage::exists($archivo)) {
            return;
        }
        $pendientes = array_values(array_filter(
            json_decode(Storage::get($archivo), true) ?: [],
            fn ($s) => ($s['usuario'] ?? '') !== $usuario
        ));
        Storage::put($archivo, json_encode($pendientes, JSON_PRETTY_PRINT));
    }

    public function logout(Request $request): RedirectResponse
    {
        DB::table('sesiones')
            ->where('id_sesion', $request->session()->getId())
            ->update(['activa' => 0, 'fin' => now()]);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('ok', 'Sesión cerrada correctamente.');
    }
}
