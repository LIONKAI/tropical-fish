<?php

namespace App\Http\Controllers;

use App\Models\Proveedor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/**
 * Gestión de proveedores (CDU-05, HU-05, RF-04). Solo administrador.
 * Esquema v3: nit único, email, contacto; eliminar físico si sin dependencias.
 */
class ProveedorController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = [
            'q' => trim((string) $request->query('q', '')),
            'tipo' => $request->query('tipo', ''),
        ];

        return view('proveedores.index', [
            'titulo' => 'Proveedores',
            'proveedores' => Proveedor::listar($filtros['q'], $filtros['tipo']),
            'filtros' => $filtros,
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
            return redirect('/proveedores')->with('error', session('error'));
        }
        try {
            Proveedor::crearProveedor($d);

            return redirect('/proveedores')->with('ok', 'Proveedor registrado correctamente.');
        } catch (Throwable $e) {
            return redirect('/proveedores')->with('error', $this->mensajeError($e));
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

    /** Eliminación física: solo sin productos ni lotes asociados (FK RESTRICT). */
    public function eliminar(int $id): RedirectResponse
    {
        $pr = Proveedor::find($id);
        if (! $pr) {
            return redirect('/proveedores')->with('error', 'El proveedor no existe.');
        }
        try {
            $pr->delete();

            return redirect('/proveedores')->with('ok', 'Proveedor eliminado definitivamente.');
        } catch (Throwable $e) {
            return redirect('/proveedores')->with(
                'error',
                'No se puede eliminar: el proveedor tiene productos, entradas o lotes. Desactívelo en su lugar.'
            );
        }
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
            'nit' => trim((string) $request->input('nit', '')) ?: null,
            'nombre' => trim((string) $request->input('nombre', '')),
            'contacto' => trim((string) $request->input('contacto', '')) ?: null,
            'telefono' => trim((string) $request->input('telefono', '')) ?: null,
            'email' => trim((string) $request->input('email', '')) ?: null,
            'direccion' => trim((string) $request->input('direccion', '')) ?: null,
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
