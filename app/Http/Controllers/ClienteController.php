<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/**
 * Clientes para el historial de ventas (RF-10). Esquema v3:
 * código CLI-##### automático, ci_nit único, CRUD completo.
 */
class ClienteController extends Controller
{
    public function index(): View
    {
        return view('clientes.index', [
            'titulo' => 'Clientes',
            'clientes' => Cliente::listar(),
        ]);
    }

    public function guardar(Request $request): RedirectResponse
    {
        $d = $this->validar($request);
        if (! $d) {
            return redirect('/clientes');
        }
        try {
            Cliente::crearCliente($d);

            return redirect('/clientes')->with('ok', 'Cliente registrado.');
        } catch (Throwable $e) {
            return redirect('/clientes')->with('error', $this->mensajeError($e));
        }
    }

    public function actualizar(Request $request, int $id): RedirectResponse
    {
        $d = $this->validar($request);
        if (! $d) {
            return redirect('/clientes');
        }
        try {
            Cliente::findOrFail($id)->actualizarDatos($d);

            return redirect('/clientes')->with('ok', 'Cliente actualizado.');
        } catch (Throwable $e) {
            return redirect('/clientes')->with('error', $this->mensajeError($e));
        }
    }

    public function cambiarEstado(int $id): RedirectResponse
    {
        $c = Cliente::find($id);
        if ($c) {
            $c->cambiarEstado(! $c->activo);

            return redirect('/clientes')->with('ok', $c->activo ? 'Cliente activado.' : 'Cliente desactivado.');
        }

        return redirect('/clientes');
    }

    /** Eliminación física: solo sin ventas asociadas (FK RESTRICT). */
    public function eliminar(int $id): RedirectResponse
    {
        $c = Cliente::find($id);
        if (! $c) {
            return redirect('/clientes')->with('error', 'El cliente no existe.');
        }
        try {
            $c->delete();

            return redirect('/clientes')->with('ok', 'Cliente eliminado definitivamente.');
        } catch (Throwable $e) {
            return redirect('/clientes')->with(
                'error',
                'No se puede eliminar: el cliente tiene ventas registradas. Desactívelo en su lugar.'
            );
        }
    }

    /** Búsqueda JSON para asociar cliente en la venta. */
    public function buscarJson(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        return response()->json(Cliente::buscar($q));
    }

    private function validar(Request $request): ?array
    {
        $d = [
            'ci_nit' => trim((string) $request->input('ci_nit', '')) ?: null,
            'nombre' => trim((string) $request->input('nombre', '')),
            'telefono' => trim((string) $request->input('telefono', '')) ?: null,
            'email' => trim((string) $request->input('email', '')) ?: null,
        ];
        if ($d['nombre'] === '') {
            session()->flash('error', 'El nombre del cliente es obligatorio.');

            return null;
        }

        return $d;
    }
}
