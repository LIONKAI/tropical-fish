<?php

namespace App\Http\Controllers;

use App\Models\Proveedor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/**
 * Gestión de proveedores (CDU-05, HU-05, RF-04). Solo administrador.
 */
class ProveedorController extends Controller
{
    public function index(): View
    {
        return view('proveedores.index', [
            'titulo' => 'Proveedores',
            'proveedores' => Proveedor::listar(),
        ]);
    }

    public function crear(): View
    {
        return view('proveedores.form', ['titulo' => 'Nuevo proveedor', 'pr' => null]);
    }

    public function guardar(Request $request): RedirectResponse
    {
        $d = $this->validar($request);
        if (! $d) {
            return redirect('/proveedores/crear');
        }
        try {
            Proveedor::crearProveedor($d);

            return redirect('/proveedores')->with('ok', 'Proveedor registrado correctamente.');
        } catch (Throwable $e) {
            return redirect('/proveedores/crear')->with('error', $this->mensajeError($e));
        }
    }

    public function editar(int $id): View|RedirectResponse
    {
        $pr = Proveedor::find($id);
        if (! $pr) {
            return redirect('/proveedores')->with('error', 'El proveedor no existe.');
        }

        return view('proveedores.form', ['titulo' => 'Editar proveedor', 'pr' => $pr]);
    }

    public function actualizar(Request $request, int $id): RedirectResponse
    {
        $d = $this->validar($request);
        if (! $d) {
            return redirect("/proveedores/editar/$id");
        }
        try {
            Proveedor::findOrFail($id)->actualizarDatos($d);

            return redirect('/proveedores')->with('ok', 'Proveedor actualizado.');
        } catch (Throwable $e) {
            return redirect("/proveedores/editar/$id")->with('error', $this->mensajeError($e));
        }
    }

    public function cambiarEstado(int $id): RedirectResponse
    {
        $pr = Proveedor::find($id);
        if ($pr) {
            $pr->cambiarEstado(! $pr->activo);

            return redirect('/proveedores')->with('ok', $pr->activo ? 'Proveedor activado.' : 'Proveedor desactivado.');
        }

        return redirect('/proveedores');
    }

    public function ver(int $id): View|RedirectResponse
    {
        $pr = Proveedor::find($id);
        if (! $pr) {
            return redirect('/proveedores')->with('error', 'El proveedor no existe.');
        }
        $det = Proveedor::detalle($id);

        return view('proveedores.ver', [
            'titulo' => 'Proveedor: '.$pr->nombre,
            'pr' => $pr,
            'productos' => $det['productos'],
            'lotes' => $det['lotes'],
        ]);
    }

    private function validar(Request $request): ?array
    {
        $d = [
            'nombre' => trim((string) $request->input('nombre', '')),
            'telefono' => $request->input('telefono'),
            'correo' => $request->input('correo'),
            'direccion' => $request->input('direccion'),
            'tipo' => $request->input('tipo', 'eventual'),
        ];
        if ($d['nombre'] === '') {
            session()->flash('error', 'El nombre del proveedor es obligatorio.');

            return null;
        }
        if (! in_array($d['tipo'], ['fijo', 'eventual'], true)) {
            $d['tipo'] = 'eventual';
        }

        return $d;
    }
}
