<?php

namespace App\Http\Controllers;

use App\Models\EntradaMercaderia;
use App\Models\Proveedor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

/**
 * Entradas de mercadería, no peces (CDU-06, HU-06, RF-06).
 * Esquema v3: código ENT-##### por trigger, total automático,
 * anulación que revierte stock, líneas editables/eliminables.
 */
class EntradaController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = [
            'desde' => $request->query('desde', ''),
            'hasta' => $request->query('hasta', ''),
            'proveedor' => (int) $request->query('proveedor', 0),
            'estado' => $request->query('estado', ''),
        ];

        return view('entradas.index', [
            'titulo' => 'Entradas de mercadería',
            'entradas' => EntradaMercaderia::listar($filtros),
            'filtros' => $filtros,
            'proveedores' => Proveedor::listar(soloActivos: true),
        ]);
    }

    public function crear(): View
    {
        return view('entradas.crear', [
            'titulo' => 'Nueva entrada de mercadería',
            'proveedores' => Proveedor::listar(soloActivos: true),
        ]);
    }

    public function guardar(Request $request): RedirectResponse
    {
        $proveedorId = (int) $request->input('id_proveedor', 0);
        $productos = $request->input('id_producto', []);
        $cantidades = $request->input('cantidad', []);
        $precios = $request->input('precio_compra', []);

        if (! $proveedorId) {
            return redirect('/entradas/crear')->with('error', 'Debe seleccionar el proveedor.');
        }

        $lineas = [];
        foreach ($productos as $i => $pid) {
            $pid = (int) $pid;
            $cant = (int) ($cantidades[$i] ?? 0);
            $precio = (float) ($precios[$i] ?? 0);
            if ($pid > 0 && $cant > 0 && $precio >= 0) {
                $lineas[] = ['id_producto' => $pid, 'cantidad' => $cant, 'precio_compra' => $precio];
            }
        }
        if (! $lineas) {
            return redirect('/entradas/crear')->with('error', 'Agregue al menos un producto con cantidad válida.');
        }

        try {
            $id = EntradaMercaderia::registrar([
                'id_proveedor' => $proveedorId,
                'id_usuario' => Auth::id(),
                'nro_documento' => $request->input('nro_documento'),
                'observaciones' => $request->input('observaciones'),
            ], $lineas);

            return redirect("/entradas/ver/$id")->with('ok', 'Entrada registrada; el stock se actualizó automáticamente.');
        } catch (Throwable $e) {
            return redirect('/entradas/crear')->with('error', $this->mensajeError($e));
        }
    }

    public function ver(int $id): View|RedirectResponse
    {
        $entrada = EntradaMercaderia::obtenerCompleta($id);
        if (! $entrada) {
            return redirect('/entradas')->with('error', 'La entrada no existe.');
        }

        return view('entradas.ver', [
            'titulo' => 'Entrada '.$entrada->codigo,
            'e' => $entrada,
            'detalle' => EntradaMercaderia::detalle($id),
        ]);
    }

    /** Anula la entrada con motivo: el trigger revierte el stock. */
    public function anular(Request $request, int $id): RedirectResponse
    {
        $motivo = trim((string) $request->input('motivo_anulacion', ''));
        if ($motivo === '') {
            return redirect("/entradas/ver/$id")->with('error', 'Indique el motivo de la anulación.');
        }
        try {
            EntradaMercaderia::anular($id, $motivo, Auth::id());

            return redirect("/entradas/ver/$id")->with('ok', 'Entrada anulada; el stock fue revertido.');
        } catch (Throwable $e) {
            return redirect("/entradas/ver/$id")->with('error', $this->mensajeError($e));
        }
    }

    /** Corrige cantidad/precio de una línea vigente (ajuste por diferencia). */
    public function actualizarLinea(Request $request, int $id): RedirectResponse
    {
        $idDetalle = (int) $request->input('id_detalle_entrada', 0);
        $cantidad = (int) $request->input('cantidad', 0);
        $precio = (float) $request->input('precio_compra', 0);
        if (! $idDetalle || $cantidad <= 0 || $precio < 0) {
            return redirect("/entradas/ver/$id")->with('error', 'Cantidad o precio inválidos.');
        }
        try {
            DB::table('detalle_entradas')
                ->where('id_detalle_entrada', $idDetalle)
                ->where('id_entrada', $id)
                ->update(['cantidad' => $cantidad, 'precio_compra' => $precio]);

            return redirect("/entradas/ver/$id")->with('ok', 'Línea actualizada; stock y total ajustados.');
        } catch (Throwable $e) {
            return redirect("/entradas/ver/$id")->with('error', $this->mensajeError($e));
        }
    }

    /** Elimina una línea de la entrada (descuenta el stock y el total). */
    public function eliminarLinea(Request $request, int $id): RedirectResponse
    {
        $idDetalle = (int) $request->input('id_detalle_entrada', 0);
        try {
            DB::table('detalle_entradas')
                ->where('id_detalle_entrada', $idDetalle)
                ->where('id_entrada', $id)
                ->delete();

            return redirect("/entradas/ver/$id")->with('ok', 'Línea eliminada; el stock fue descontado.');
        } catch (Throwable $e) {
            return redirect("/entradas/ver/$id")->with('error', $this->mensajeError($e));
        }
    }
}
