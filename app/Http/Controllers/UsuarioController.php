<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

/**
 * Administración de usuarios y sesiones activas
 * (HU-01, HU-02, RNF-08). Esquema v3: ci único, nombre_completo,
 * códigos USR-####, restablecer clave, protección del último admin.
 */
class UsuarioController extends Controller
{
    public function index(): View
    {
        return view('usuarios.index', [
            'titulo' => 'Usuarios',
            'usuarios' => Usuario::listar(),
            'solicitudes' => AuthController::solicitudesClave(),
        ]);
    }

    public function crear(): View
    {
        return view('usuarios.form', ['titulo' => 'Nuevo usuario', 'u' => null]);
    }

    public function guardar(Request $request): RedirectResponse
    {
        $d = $this->validar($request);
        if (! $d) {
            return redirect('/usuarios/crear');
        }
        try {
            Usuario::crearUsuario($d);

            return redirect('/usuarios')->with('ok', 'Usuario registrado correctamente.');
        } catch (Throwable $e) {
            return redirect('/usuarios/crear')->with('error', $this->mensajeError($e));
        }
    }

    public function editar(int $id): View|RedirectResponse
    {
        $u = Usuario::find($id);
        if (! $u) {
            return redirect('/usuarios')->with('error', 'El usuario no existe.');
        }

        return view('usuarios.form', ['titulo' => 'Editar usuario', 'u' => $u]);
    }

    public function actualizar(Request $request, int $id): RedirectResponse
    {
        $d = $this->validar($request, requerirClave: false);
        if (! $d) {
            return redirect("/usuarios/editar/$id");
        }
        try {
            Usuario::findOrFail($id)->actualizarDatos($d);

            return redirect('/usuarios')->with('ok', 'Usuario actualizado.');
        } catch (Throwable $e) {
            return redirect("/usuarios/editar/$id")->with('error', $this->mensajeError($e));
        }
    }

    /** Restablece la clave con una temporal generada (solicitud de recuperación). */
    public function restablecerClave(int $id): RedirectResponse
    {
        $u = Usuario::find($id);
        if (! $u) {
            return redirect('/usuarios')->with('error', 'El usuario no existe.');
        }
        $temporal = $u->restablecerClave();
        AuthController::descartarSolicitud($u->usuario);

        return redirect('/usuarios')->with(
            'ok',
            "Clave restablecida para {$u->usuario}. Nueva clave temporal: <b>{$temporal}</b> (entréguela al usuario y pídale cambiarla)."
        );
    }

    public function cambiarEstado(int $id): RedirectResponse
    {
        if ($id === Auth::id()) {
            return redirect('/usuarios')->with('error', 'No puede desactivar su propia cuenta en sesión.');
        }
        $u = Usuario::find($id);
        if (! $u) {
            return redirect('/usuarios');
        }
        if ($u->activo && $u->rol === 'administrador' && Usuario::ultimoAdminActivo($id)) {
            return redirect('/usuarios')->with('error', 'No se puede desactivar al último administrador activo.');
        }
        $u->cambiarEstado(! $u->activo);
        if (! $u->activo) {
            DB::table('sesiones')->where('id_usuario', $id)->update(['activa' => 0, 'fin' => now()]);
        }

        return redirect('/usuarios')->with('ok', $u->activo ? 'Usuario reactivado.' : 'Usuario desactivado.');
    }

    /** Eliminación física: solo si no registró movimientos (FK RESTRICT). */
    public function eliminar(int $id): RedirectResponse
    {
        if ($id === Auth::id()) {
            return redirect('/usuarios')->with('error', 'No puede eliminar su propia cuenta en sesión.');
        }
        $u = Usuario::find($id);
        if (! $u) {
            return redirect('/usuarios');
        }
        if ($u->rol === 'administrador' && Usuario::ultimoAdminActivo($id)) {
            return redirect('/usuarios')->with('error', 'No se puede eliminar al último administrador activo.');
        }
        try {
            DB::table('sesiones')->where('id_usuario', $id)->delete();
            $u->delete();

            return redirect('/usuarios')->with('ok', 'Usuario eliminado definitivamente.');
        } catch (Throwable $e) {
            return redirect('/usuarios')->with(
                'error',
                'No se puede eliminar: el usuario tiene movimientos registrados. Desactívelo en su lugar.'
            );
        }
    }

    /** Bitácora de sesiones activas y recientes (RNF-08). */
    public function sesiones(): View
    {
        return view('usuarios.sesiones', [
            'titulo' => 'Sesiones de usuarios',
            'sesiones' => DB::table('sesiones as s')
                ->leftJoin('usuarios as u', 'u.id_usuario', '=', 's.id_usuario')
                ->orderByDesc('s.ultima_actividad')
                ->limit(100)
                ->get(['s.*', 'u.usuario', 'u.nombre_completo', 'u.codigo'])
                ->all(),
        ]);
    }

    /** Cierra una sesión concreta desde el panel (administrador). */
    public function cerrarSesion(Request $request): RedirectResponse
    {
        $idSesion = (string) $request->input('id_sesion', '');
        DB::table('sesiones')->where('id_sesion', $idSesion)
            ->update(['activa' => 0, 'fin' => now()]);
        if ($idSesion === $request->session()->getId()) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect('/login')->with('ok', 'Su sesión fue cerrada.');
        }

        return redirect('/usuarios/sesiones')->with('ok', 'Sesión cerrada.');
    }

    private function validar(Request $request, bool $requerirClave = true): ?array
    {
        $d = [
            'ci' => trim((string) $request->input('ci', '')),
            'nombre_completo' => trim((string) $request->input('nombre_completo', '')),
            'telefono' => trim((string) $request->input('telefono', '')) ?: null,
            'usuario' => trim((string) $request->input('usuario', '')),
            'rol' => $request->input('rol', 'vendedor'),
            'clave' => (string) $request->input('clave', ''),
        ];
        if ($d['ci'] === '' || $d['nombre_completo'] === '' || $d['usuario'] === '') {
            session()->flash('error', 'CI, nombre completo y usuario son obligatorios.');

            return null;
        }
        if (! in_array($d['rol'], ['administrador', 'vendedor'], true)) {
            $d['rol'] = 'vendedor';
        }
        if ($requerirClave && strlen((string) $request->input('clave', '')) < 4) {
            session()->flash('error', 'La contraseña debe tener al menos 4 caracteres.');

            return null;
        }

        return $d;
    }
}
