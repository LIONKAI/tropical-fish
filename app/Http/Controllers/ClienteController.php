<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/**
 * Clientes para el historial de ventas (RF-10).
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
        $nombre = trim((string) $request->input('nombre', ''));
        if ($nombre === '') {
            return redirect('/clientes')->with('error', 'El nombre del cliente es obligatorio.');
        }
        try {
            Cliente::crearCliente($nombre, $request->input('telefono'));

            return redirect('/clientes')->with('ok', 'Cliente registrado.');
        } catch (Throwable $e) {
            return redirect('/clientes')->with('error', $this->mensajeError($e));
        }
    }

    /** Búsqueda JSON para asociar cliente en la venta. */
    public function buscarJson(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        return response()->json(Cliente::buscar($q));
    }
}
