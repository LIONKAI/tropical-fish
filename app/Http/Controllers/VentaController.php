<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Venta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;

/**
 * Registro y consulta de ventas (CDU-07, CDU-08, HU-08, HU-09: RF-08 a RF-12).
 * La venta y el descuento de stock se ejecutan en una transacción.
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
        ];
        $ventas = Venta::listar($filtros);
        $totalPeriodo = array_sum(array_column($ventas, 'total'));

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
        $clienteId = (int) $request->input('cliente_id', 0);
        $nuevoCliente = trim((string) $request->input('cliente_nuevo', ''));
        if (! $clienteId && $nuevoCliente !== '') {
            $clienteId = Cliente::crearCliente($nuevoCliente, $request->input('cliente_telefono'));
        }

        $productos = $request->input('producto_id', []);
        $cantidades = $request->input('cantidad', []);
        $precios = $request->input('precio_unitario', []);

        $lineas = [];
        foreach ($productos as $i => $pid) {
            $pid = (int) $pid;
            $cant = (int) ($cantidades[$i] ?? 0);
            $precio = (float) ($precios[$i] ?? 0);
            if ($pid > 0 && $cant > 0 && $precio >= 0) {
                $lineas[] = [
                    'producto_id' => $pid,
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
                'usuario_id' => Auth::id(),
                'cliente_id' => $clienteId ?: null,
                'forma_pago' => $pago,
                'canal' => $canal,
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
            'titulo' => 'Venta #'.$venta->id,
            'v' => $venta,
            'detalle' => Venta::detalle($id),
        ]);
    }
}
