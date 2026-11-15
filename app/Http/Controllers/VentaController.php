<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Venta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

/**
 * Registro y consulta de ventas (CDU-07, CDU-08, HU-08, HU-09: RF-08 a RF-12).
 * Esquema v3: código VEN-##### por trigger, anulación con motivo
 * (devuelve stock), edición/eliminación de líneas por diferencia.
 */
class VentaController extends Controller
{
    private const PAGOS = ['efectivo', 'qr'];

    private const CANALES = ['presencial', 'whatsapp', 'facebook', 'tiktok', 'instagram', 'otro'];

    public function index(Request $request): View
    {
        $filtros = [
            'desde' => $request->query('desde', ''),
            'hasta' => $request->query('hasta', ''),
            'forma_pago' => $request->query('forma_pago', ''),
            'canal' => $request->query('canal', ''),
            'estado' => $request->query('estado', ''),
        ];
        $ventas = Venta::listar($filtros);
        $totalPeriodo = array_sum(array_map(
            fn ($v) => $v->estado === 'registrada' ? (float) $v->total : 0,
            $ventas
        ));

        return view('ventas.index', [
            'titulo' => 'Historial de ventas',
            'ventas' => $ventas,
            'filtros' => $filtros,
            'totalPeriodo' => $totalPeriodo,
        ]);
    }

    public function crear(): View
    {
        return view('ventas.crear', ['titulo' => 'Registrar venta']);
    }

    public function guardar(Request $request): RedirectResponse
    {
        $pago = $request->input('forma_pago', '');
        $canal = $request->input('canal', '');
        if (! in_array($pago, self::PAGOS, true) || ! in_array($canal, self::CANALES, true)) {
            return redirect('/ventas/crear')->with('error', 'Seleccione la forma de pago y el canal de venta.');
        }

        // Cliente: existente o nuevo (opcional)
        $clienteId = (int) $request->input('id_cliente', 0);
        $nuevoCliente = trim((string) $request->input('cliente_nuevo', ''));
        if (! $clienteId && $nuevoCliente !== '') {
            $clienteId = Cliente::crearCliente([
                'ci_nit' => $request->input('cliente_ci_nit'),
                'nombre' => $nuevoCliente,
                'telefono' => $request->input('cliente_telefono'),
                'email' => null,
            ]);
        }

        $productos = $request->input('id_producto', []);
        $cantidades = $request->input('cantidad', []);
        $precios = $request->input('precio_unitario', []);

        $lineas = [];
        foreach ($productos as $i => $pid) {
            $pid = (int) $pid;
            $cant = (int) ($cantidades[$i] ?? 0);
            $precio = (float) ($precios[$i] ?? 0);
            if ($pid > 0 && $cant > 0 && $precio >= 0) {
                $lineas[] = [
                    'id_producto' => $pid,
                    'cantidad' => $cant,
                    'precio_unitario' => $precio,
                ];
            }
        }
        if (! $lineas) {
            return redirect('/ventas/crear')->with('error', 'Agregue al menos un producto con cantidad válida.');
        }

        try {
            $id = Venta::registrar([
                'id_usuario' => Auth::id(),
                'id_cliente' => $clienteId ?: null,
                'forma_pago' => $pago,
                'canal' => $canal,
                'observaciones' => $request->input('observaciones'),
            ], $lineas);

            return redirect("/ventas/ver/$id")->with('ok', 'Venta registrada correctamente.');
        } catch (Throwable $e) {
            // p. ej. "No hay stock suficiente para completar la venta" (trigger)
            return redirect('/ventas/crear')->with('error', $this->mensajeError($e));
        }
    }

    public function ver(int $id): View|RedirectResponse
    {
        $venta = Venta::obtenerCompleta($id);
        if (! $venta) {
            return redirect('/ventas')->with('error', 'La venta no existe.');
        }

        return view('ventas.ver', [
            'titulo' => 'Venta '.$venta->codigo,
            'v' => $venta,
            'detalle' => Venta::detalle($id),
        ]);
    }

    /** Anula la venta con motivo: el trigger devuelve el stock. */
    public function anular(Request $request, int $id): RedirectResponse
    {
        $motivo = trim((string) $request->input('motivo_anulacion', ''));
        if ($motivo === '') {
            return redirect("/ventas/ver/$id")->with('error', 'Indique el motivo de la anulación.');
        }
        try {
            Venta::anular($id, $motivo, Auth::id());

            return redirect("/ventas/ver/$id")->with('ok', 'Venta anulada; los productos volvieron al stock.');
        } catch (Throwable $e) {
            return redirect("/ventas/ver/$id")->with('error', $this->mensajeError($e));
        }
    }

    /** Corrige cantidad/precio de una línea vigente (ajuste por diferencia). */
    public function actualizarLinea(Request $request, int $id): RedirectResponse
    {
        $idDetalle = (int) $request->input('id_detalle', 0);
        $cantidad = (int) $request->input('cantidad', 0);
        $precio = (float) $request->input('precio_unitario', 0);
        if (! $idDetalle || $cantidad <= 0 || $precio < 0) {
            return redirect("/ventas/ver/$id")->with('error', 'Cantidad o precio inválidos.');
        }
        try {
            DB::table('detalle_ventas')
                ->where('id_detalle', $idDetalle)
                ->where('id_venta', $id)
                ->update(['cantidad' => $cantidad, 'precio_unitario' => $precio]);

            return redirect("/ventas/ver/$id")->with('ok', 'Línea actualizada; stock y total ajustados.');
        } catch (Throwable $e) {
            return redirect("/ventas/ver/$id")->with('error', $this->mensajeError($e));
        }
    }

    /** Elimina una línea de la venta (devuelve el stock y descuenta el total). */
    public function eliminarLinea(Request $request, int $id): RedirectResponse
    {
        $idDetalle = (int) $request->input('id_detalle', 0);
        try {
            DB::table('detalle_ventas')
                ->where('id_detalle', $idDetalle)
                ->where('id_venta', $id)
                ->delete();

            return redirect("/ventas/ver/$id")->with('ok', 'Línea eliminada; el producto volvió al stock.');
        } catch (Throwable $e) {
            return redirect("/ventas/ver/$id")->with('error', $this->mensajeError($e));
        }
    }
}
