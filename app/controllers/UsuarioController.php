<?php

/**
 * UsuarioController — Gestión de usuarios y roles (CDU-02, HU-02).
 * Solo administrador.
 */
class UsuarioController extends Controller
{
    public function index(): void
    {
        $this->requiereAdmin();
        $this->render('usuarios/index', [
            'titulo'   => 'Usuarios',
            'usuarios' => (new Usuario())->listar(),
        ]);
    }

    public function crear(): void
    {
        $this->requiereAdmin();
        $this->render('usuarios/form', ['titulo' => 'Nuevo usuario', 'u' => null]);
    }

    public function guardar(): void
    {
        $this->requiereAdmin();
        $d = $this->validar();
        if (!$d) {
            $this->redirigir('usuarios/crear');
        }
        try {
            (new Usuario())->crear($d);
            Session::flash('ok', 'Usuario registrado correctamente.');
            $this->redirigir('usuarios');
        } catch (Throwable $e) {
            Session::flash('error', $this->mensajeError($e));
            $this->redirigir('usuarios/crear');
        }
    }

    public function editar(string $id): void
    {
        $this->requiereAdmin();
        $u = (new Usuario())->obtener((int) $id);
        if (!$u) {
            Session::flash('error', 'El usuario no existe.');
            $this->redirigir('usuarios');
        }
        $this->render('usuarios/form', ['titulo' => 'Editar usuario', 'u' => $u]);
    }

    public function actualizar(string $id): void
    {
        $this->requiereAdmin();
        $d = $this->validar(true);
        if (!$d) {
            $this->redirigir("usuarios/editar/$id");
        }
        try {
            (new Usuario())->actualizar((int) $id, $d);
            Session::flash('ok', 'Usuario actualizado.');
            $this->redirigir('usuarios');
        } catch (Throwable $e) {
            Session::flash('error', $this->mensajeError($e));
            $this->redirigir("usuarios/editar/$id");
        }
    }

    public function cambiarEstado(string $id): void
    {
        $this->requiereAdmin();
        $id = (int) $id;
        if ($id === Session::usuario()['id']) {
            Session::flash('error', 'No puede desactivar su propio usuario.');
            $this->redirigir('usuarios');
        }
        $m = new Usuario();
        $u = $m->obtener($id);
        if ($u) {
            $m->cambiarEstado($id, !$u['activo']);
            Session::flash('ok', $u['activo'] ? 'Usuario desactivado.' : 'Usuario activado.');
        }
        $this->redirigir('usuarios');
    }

    /** Sesiones activas registradas en la base de datos (RNF-08). */
    public function sesiones(): void
    {
        $this->requiereAdmin();
        $this->render('usuarios/sesiones', [
            'titulo'   => 'Sesiones activas',
            'sesiones' => (new Usuario())->sesionesActivas(),
        ]);
    }

    private function validar(bool $esEdicion = false): ?array
    {
        $nombre  = $this->post('nombre', '');
        $usuario = $this->post('usuario', '');
        $rol     = $this->post('rol', 'vendedor');
        $clave   = $this->post('clave', '');

        if ($nombre === '' || $usuario === '') {
            Session::flash('error', 'El nombre y el usuario son obligatorios.');
            return null;
        }
        if (!in_array($rol, ['administrador', 'vendedor'], true)) {
            $rol = 'vendedor';
        }
        if (!$esEdicion && strlen($clave) < 6) {
            Session::flash('error', 'La contraseña debe tener al menos 6 caracteres.');
            return null;
        }
        if ($esEdicion && $clave !== '' && strlen($clave) < 6) {
            Session::flash('error', 'La contraseña debe tener al menos 6 caracteres.');
            return null;
        }
        return compact('nombre', 'usuario', 'rol', 'clave');
    }
}
