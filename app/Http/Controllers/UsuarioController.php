<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;

/**
 * Gestión de usuarios y roles (CDU-02, HU-02). Solo administrador.
 */
class UsuarioController extends Controller
{
    public function index(): View
    {
        return view('usuarios.index', [
            'titulo' => 'Usuarios',
            'usuarios' => Usuario::listar(),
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
        $d = $this->validar($request, true);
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

    public function cambiarEstado(int $id): RedirectResponse
    {
        if ($id === Auth::id()) {
            return redirect('/usuarios')->with('error', 'No puede desactivar su propio usuario.');
        }
        $u = Usuario::find($id);
        if ($u) {
            $u->cambiarEstado(! $u->activo);

            return redirect('/usuarios')->with('ok', $u->activo ? 'Usuario activado.' : 'Usuario desactivado.');
        }

        return redirect('/usuarios');
    }

    /** Sesiones activas registradas en la base de datos (RNF-08). */
    public function sesiones(): View
    {
        return view('usuarios.sesiones', [
            'titulo' => 'Sesiones activas',
            'sesiones' => Usuario::sesionesActivas(),
        ]);
    }

    private function validar(Request $request, bool $esEdicion = false): ?array
    {
        $nombre = trim((string) $request->input('nombre', ''));
        $usuario = trim((string) $request->input('usuario', ''));
        $rol = $request->input('rol', 'vendedor');
        $clave = (string) $request->input('clave', '');

        if ($nombre === '' || $usuario === '') {
            session()->flash('error', 'El nombre y el usuario son obligatorios.');

            return null;
        }
        if (! in_array($rol, ['administrador', 'vendedor'], true)) {
            $rol = 'vendedor';
        }
        if ((! $esEdicion && strlen($clave) < 6) || ($esEdicion && $clave !== '' && strlen($clave) < 6)) {
            session()->flash('error', 'La contraseña debe tener al menos 6 caracteres.');

            return null;
        }

        return compact('nombre', 'usuario', 'rol', 'clave');
    }
}
