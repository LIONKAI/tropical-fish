<?php

namespace App\Http\Controllers;

use App\Models\EntradaMercaderia;
use App\Models\Proveedor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;

/**
 * Entradas de mercadería, no peces (CDU-06, HU-06, RF-06).
 * El stock se actualiza por triggers. Solo administrador.
 */
class EntradaController extends Controller
{
    public function index(): View
    {
        return view('entradas.index', [
            'titulo' => 'Entradas de mercadería',
            'entradas' => EntradaMercaderia::listar(),
        ]);
    }

    public function crear(): View
    {
        return view('entradas.crear', [
            'titulo' => 'Nueva entrada de mercadería',
            'proveedores' => Proveedor::listar(true),
        ]);
    }

    public function guardar(Request $request): RedirectResponse
    {
        $proveedorId = (int) $request->input('proveedor_id', 0);
        $productos = $request->input('producto_id', []);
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
                $lineas[] = ['producto_id' => $pid, 'cantidad' => $cant, 'precio_compra' => $precio];
            }
        }
        if (! $lineas) {
            return redirect('/entradas/crear')->with('error', 'Agregue al menos un producto con cantidad válida.');
        }

        try {
            $id = EntradaMercaderia::registrar([
                'proveedor_id' => $proveedorId,
                'usuario_id' => Auth::id(),
                'nro_documento' => $request->input('nro_documento'),
                'observacion' => $request->input('observacion'),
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
            'titulo' => 'Entrada #'.$entrada->id,
            'e' => $entrada,
            'detalle' => EntradaMercaderia::detalle($id),
        ]);
    }
}
