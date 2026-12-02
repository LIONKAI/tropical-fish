<?php

namespace App\Http\Controllers;

use App\Models\Sesion;
use App\Models\SolicitudClave;
use App\Models\Usuario;
use App\Support\PoliticaClave;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UsuarioController extends Controller
{
    public function index()
    {
        return view('usuarios.index', [
            'usuarios' => Usuario::orderBy('codigo')->get(),
            'proximoCodigo' => Usuario::proximoCodigo(),
            'solicitudes' => SolicitudClave::with('usuario')->where('estado', 'pendiente')->latest()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);
        $datos['codigo'] = Usuario::proximoCodigo();
        $datos['estado'] = 'activo';

        Usuario::create($datos);

        return back()->with('exito', "Usuario {$datos['usuario']} creado.");
    }

    public function edit(Usuario $usuario)
    {
        return view('usuarios.edit', compact('usuario'));
    }

    public function update(Request $request, Usuario $usuario)
    {
        $datos = $this->validar($request, $usuario);
        if (empty($datos['password'])) {
            unset($datos['password']);
        }
        if ($usuario->id === auth()->id() && $datos['rol'] !== 'administrador') {
            return back()->withInput()->withErrors(['rol' => 'No puedes quitarte a ti mismo el rol de administrador.']);
        }
        if ($usuario->rol === 'administrador' && $datos['rol'] !== 'administrador' && ($error = $this->protegerUltimoAdmin($usuario))) {
            return back()->withInput()->withErrors(['rol' => 'No se puede cambiar el rol del último administrador activo.']);
        }

        $usuario->update($datos);
        if (isset($datos['password'])) {
            // Clave cambiada: se cierran sus otras sesiones y el "Recordarme"
            $this->cerrarSesiones($usuario, excepto: $request->session()->getId());
        }

        return redirect()->route('usuarios.index')->with('exito', 'Usuario actualizado.');
    }

    public function desactivar(Usuario $usuario)
    {
        if ($usuario->id === auth()->id()) {
            return back()->with('error', 'No puedes desactivar tu propia cuenta mientras la usas.');
        }
        if ($error = $this->protegerUltimoAdmin($usuario)) {
            return back()->with('error', $error);
        }

        $usuario->update(['estado' => 'inactivo']);
        // HU-02: se le cierra al instante cualquier sesión abierta
        $this->cerrarSesiones($usuario);

        return back()->with('exito', "Usuario {$usuario->usuario} desactivado.");
    }

    public function reactivar(Usuario $usuario)
    {
        $usuario->update(['estado' => 'activo']);

        return back()->with('exito', "Usuario {$usuario->usuario} reactivado.");
    }

    // Solo se elimina si no tiene ventas ni sesiones registradas
    public function destroy(Usuario $usuario)
    {
        if ($usuario->id === auth()->id()) {
            return back()->with('error', 'No puedes eliminar tu propia cuenta.');
        }
        if ($error = $this->protegerUltimoAdmin($usuario)) {
            return back()->with('error', $error);
        }
        if ($usuario->ventas()->exists() || $usuario->sesiones()->exists()) {
            return back()->with('error', 'El usuario tiene ventas o sesiones registradas. Solo puede desactivarse.');
        }

        $usuario->delete();

        return back()->with('exito', 'Usuario eliminado.');
    }

    // Genera una clave temporal y la muestra una sola vez al administrador
    public function restablecer(Usuario $usuario)
    {
        // Clave temporal que cumple la política de contraseñas
        $temporal = PoliticaClave::temporal();
        $usuario->update(['password' => $temporal]);
        $this->cerrarSesiones($usuario, excepto: request()->session()->getId());

        SolicitudClave::where('usuario_id', $usuario->id)->where('estado', 'pendiente')
            ->update(['estado' => 'atendida', 'atendida_por' => auth()->id()]);

        return back()->with('exito', "Clave restablecida para {$usuario->usuario}. Nueva clave temporal: {$temporal} — entrégala al usuario y pídele que la cambie.");
    }

    public function sesiones()
    {
        return view('usuarios.sesiones', [
            'sesiones' => Sesion::with('usuario')->latest('inicio')->paginate(20),
        ]);
    }

    private function protegerUltimoAdmin(Usuario $usuario): ?string
    {
        $adminsActivos = Usuario::where('rol', 'administrador')->where('estado', 'activo')->count();

        if ($usuario->rol === 'administrador' && $usuario->estado === 'activo' && $adminsActivos <= 1) {
            return 'No se puede desactivar ni eliminar al último administrador activo.';
        }

        return null;
    }

    /**
     * Cierra todas las sesiones abiertas del usuario (sesiones en base de datos)
     * y anula su token de "Recordarme".
     */
    private function cerrarSesiones(Usuario $usuario, ?string $excepto = null): void
    {
        DB::table('sessions')->where('user_id', $usuario->id)
            ->when($excepto, fn ($q) => $q->where('id', '!=', $excepto))
            ->delete();
        $usuario->forceFill(['remember_token' => null])->saveQuietly();
        Sesion::where('usuario_id', $usuario->id)->whereNull('fin')->update(['fin' => now()]);
    }

    /**
     * HU-02: validación estricta. Los errores vuelven al formulario y se
     * muestran debajo de cada campo (además se validan en vivo en el navegador).
     */
    private function validar(Request $request, ?Usuario $usuario = null): array
    {
        $this->normalizar($request, textos: ['nombre'], documentos: ['ci']);
        $request->merge(['usuario' => mb_strtolower(trim((string) $request->input('usuario')))]);
        $exigirClave = $usuario === null || filled($request->input('password'));

        return $request->validate([
            'nombre' => ['required', 'string', 'min:5', 'max:150', 'regex:'.self::PATRON_NOMBRE_PERSONA],
            'ci' => ['required', 'string', 'max:20', 'regex:/^\d{5,10}(-[0-9A-Z]{1,2})?$/', Rule::unique('usuarios', 'ci')->ignore($usuario)],
            'usuario' => ['required', 'string', 'min:4', 'max:20', 'regex:/^[a-z][a-z0-9._]*$/', Rule::unique('usuarios', 'usuario')->ignore($usuario)],
            'password' => $exigirClave
                ? ['required', 'string', 'confirmed', function ($attr, $valor, $fail) use ($request) {
                    if ($msg = PoliticaClave::mensaje((string) $valor, $request->input('usuario'))) {
                        $fail($msg);
                    }
                }]
                : ['nullable'],
            'rol' => ['required', Rule::in(['administrador', 'vendedor'])],
        ], [
            'nombre.required' => 'Escribe el nombre completo.',
            'nombre.regex' => 'Escribe nombre y apellido usando solo letras (ej. Ana Pérez).',
            'ci.required' => 'Ingresa el CI.',
            'ci.regex' => 'El CI debe tener de 5 a 10 dígitos, con complemento opcional (ej. 1234567 o 1234567-1A).',
            'ci.unique' => 'Ya existe un usuario con ese CI.',
            'usuario.required' => 'Elige un nombre de usuario.',
            'usuario.regex' => 'El usuario debe empezar con una letra y solo puede tener minúsculas, números, punto o guion bajo (sin espacios ni tildes).',
            'usuario.unique' => 'Ese nombre de usuario ya está en uso. Elige otro.',
            'password.required' => 'Escribe una contraseña.',
            'password.confirmed' => 'Las contraseñas no coinciden. Escríbela igual en ambos campos.',
            'rol.required' => 'Selecciona el rol.',
            'rol.in' => 'Selecciona un rol válido.',
        ]);
    }
}
