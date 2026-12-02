<?php

namespace App\Http\Controllers;

use App\Models\Sesion;
use App\Models\SolicitudClave;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('inicio');
        }

        return view('auth.login');
    }

    private const MAX_INTENTOS = 5;          // por usuario y equipo

    private const MAX_INTENTOS_EQUIPO = 20;  // por equipo (todas las cuentas)

    private const BLOQUEO_SEGUNDOS = 300;    // 5 minutos

    public function login(Request $request)
    {
        $request->merge(['usuario' => mb_strtolower(trim((string) $request->input('usuario')))]);
        $credenciales = $request->validate([
            'usuario' => ['required', 'string', 'max:50', 'not_regex:/\s/'],
            'password' => ['required', 'string', 'max:128'],
        ], [
            'usuario.required' => 'Ingresa tu nombre de usuario.',
            'usuario.not_regex' => 'El nombre de usuario no lleva espacios.',
            'usuario.max' => 'El nombre de usuario es demasiado largo.',
            'password.required' => 'Ingresa tu contraseña.',
            'password.max' => 'La contraseña es demasiado larga.',
        ]);

        // Bloqueo temporal en el SERVIDOR (CDU-01). Antes se guardaba en la sesión
        // del navegador y bastaba con borrar las cookies para saltarlo.
        $llave = 'login|'.$credenciales['usuario'].'|'.$request->ip();
        $llaveEquipo = 'login-equipo|'.$request->ip();
        if (RateLimiter::tooManyAttempts($llave, self::MAX_INTENTOS)
            || RateLimiter::tooManyAttempts($llaveEquipo, self::MAX_INTENTOS_EQUIPO)) {
            $seg = max(RateLimiter::availableIn($llave), RateLimiter::availableIn($llaveEquipo));

            return back()->with('error', 'Demasiados intentos fallidos. Por seguridad espera '.$this->tiempoLegible($seg).' e inténtalo de nuevo.')
                ->onlyInput('usuario');
        }

        if (! Auth::attempt(['usuario' => $credenciales['usuario'], 'password' => $credenciales['password']], $request->boolean('recordarme'))) {
            RateLimiter::hit($llave, self::BLOQUEO_SEGUNDOS);
            RateLimiter::hit($llaveEquipo, self::BLOQUEO_SEGUNDOS);
            $quedan = max(0, self::MAX_INTENTOS - RateLimiter::attempts($llave));
            $aviso = $quedan > 0
                ? " Te quedan {$quedan} intento(s) antes del bloqueo temporal."
                : ' Por seguridad, el acceso quedó bloqueado 5 minutos.';

            // Mismo mensaje exista o no el usuario: no se revela qué cuentas existen
            return back()->with('error', 'Usuario o contraseña incorrectos.'.$aviso)->onlyInput('usuario');
        }

        $usuario = Auth::user();

        if (! $usuario->estaActivo()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->with('error', 'Tu cuenta está desactivada. Contacta al administrador.')->onlyInput('usuario');
        }

        RateLimiter::clear($llave);
        $request->session()->regenerate(); // evita fijación de sesión

        $usuario->update(['ultimo_acceso' => now()]);

        Sesion::create([
            'usuario_id' => $usuario->id,
            'ip' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
            'inicio' => now(),
            'ultima_actividad' => now(),
        ]);

        return redirect()->intended(route('inicio'));
    }

    private function tiempoLegible(int $segundos): string
    {
        $segundos = max(1, $segundos);

        return $segundos < 60 ? "{$segundos} segundo(s)" : ((int) ceil($segundos / 60)).' minuto(s)';
    }

    public function logout(Request $request)
    {
        Sesion::where('usuario_id', Auth::id())->whereNull('fin')->latest('inicio')->first()?->update(['fin' => now()]);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function showRecuperar()
    {
        return view('auth.recuperar');
    }

    public function recuperar(Request $request)
    {
        $request->merge(['usuario' => mb_strtolower(trim((string) $request->input('usuario')))]);
        $request->validate(['usuario' => ['required', 'string', 'max:50']], [
            'usuario.required' => 'Ingresa tu nombre de usuario.',
        ]);

        // Límite de solicitudes por equipo (evita llenar la lista del administrador)
        $llave = 'recuperar|'.$request->ip();
        if (RateLimiter::tooManyAttempts($llave, 5)) {
            return back()->with('error', 'Demasiadas solicitudes. Inténtalo de nuevo en unos minutos.')->onlyInput('usuario');
        }
        RateLimiter::hit($llave, 600);

        $usuario = Usuario::where('usuario', $request->usuario)->first();

        if ($usuario) {
            SolicitudClave::firstOrCreate(
                ['usuario_id' => $usuario->id, 'estado' => 'pendiente']
            );
        }

        // Mensaje genérico: no se revela si el usuario existe o no
        return redirect()->route('login')->with('exito', 'Solicitud enviada. El administrador restablecerá tu clave de acceso.');
    }
}
