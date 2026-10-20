<?php

/**
 * ProveedorController — Gestión de proveedores (CDU-05, HU-05, RF-04).
 * Solo administrador.
 */
class ProveedorController extends Controller
{
    public function index(): void
    {
        $this->requiereAdmin();
        $this->render('proveedores/index', [
            'titulo'      => 'Proveedores',
            'proveedores' => (new Proveedor())->listar(),
        ]);
    }

    public function crear(): void
    {
        $this->requiereAdmin();
        $this->render('proveedores/form', ['titulo' => 'Nuevo proveedor', 'pr' => null]);
    }

    public function guardar(): void
    {
        $this->requiereAdmin();
        $d = $this->validar();
        if (!$d) {
            $this->redirigir('proveedores/crear');
        }
        try {
            (new Proveedor())->crear($d);
            Session::flash('ok', 'Proveedor registrado correctamente.');
            $this->redirigir('proveedores');
        } catch (Throwable $e) {
            Session::flash('error', $this->mensajeError($e));
            $this->redirigir('proveedores/crear');
        }
    }

    public function editar(string $id): void
    {
        $this->requiereAdmin();
        $pr = (new Proveedor())->obtener((int) $id);
        if (!$pr) {
            Session::flash('error', 'El proveedor no existe.');
            $this->redirigir('proveedores');
        }
        $this->render('proveedores/form', ['titulo' => 'Editar proveedor', 'pr' => $pr]);
    }

    public function actualizar(string $id): void
    {
        $this->requiereAdmin();
        $d = $this->validar();
        if (!$d) {
            $this->redirigir("proveedores/editar/$id");
        }
        try {
            (new Proveedor())->actualizar((int) $id, $d);
            Session::flash('ok', 'Proveedor actualizado.');
            $this->redirigir('proveedores');
        } catch (Throwable $e) {
            Session::flash('error', $this->mensajeError($e));
            $this->redirigir("proveedores/editar/$id");
        }
    }

    public function cambiarEstado(string $id): void
    {
        $this->requiereAdmin();
        $m = new Proveedor();
        $pr = $m->obtener((int) $id);
        if ($pr) {
            $m->cambiarEstado((int) $id, !$pr['activo']);
            Session::flash('ok', $pr['activo'] ? 'Proveedor desactivado.' : 'Proveedor activado.');
        }
        $this->redirigir('proveedores');
    }

    public function ver(string $id): void
    {
        $this->requiereAdmin();
        $m = new Proveedor();
        $pr = $m->obtener((int) $id);
        if (!$pr) {
            Session::flash('error', 'El proveedor no existe.');
            $this->redirigir('proveedores');
        }
        $det = $m->detalle((int) $id);
        $this->render('proveedores/ver', [
            'titulo'    => 'Proveedor: ' . $pr['nombre'],
            'pr'        => $pr,
            'productos' => $det['productos'],
            'lotes'     => $det['lotes'],
        ]);
    }

    private function validar(): ?array
    {
        $d = [
            'nombre'    => $this->post('nombre', ''),
            'telefono'  => $this->post('telefono'),
            'correo'    => $this->post('correo'),
            'direccion' => $this->post('direccion'),
            'tipo'      => $this->post('tipo', 'eventual'),
        ];
        if ($d['nombre'] === '') {
            Session::flash('error', 'El nombre del proveedor es obligatorio.');
            return null;
        }
        if (!in_array($d['tipo'], ['fijo', 'eventual'], true)) {
            $d['tipo'] = 'eventual';
        }
        return $d;
    }
}
