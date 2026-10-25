<?php

namespace App\Http\Controllers;

use App\Models\LotePeces;
use App\Models\Proveedor;
use App\Models\RetiroLote;
use App\Models\Tratamiento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;

/**
 * Control de lotes de peces: recepción con condiciones del agua (CDU-09),
 * tratamientos (CDU-10) y retiros de unidades (CDU-11). RF-13 a RF-16.
 */
class LoteController extends Controller
{
    public function index(): View
    {
        return view('lotes.index', [
            'titulo' => 'Lotes de peces',
            'lotes' => LotePeces::listar(),
        ]);
    }

    public function crear(): View
    {
        return view('lotes.crear', [
            'titulo' => 'Registrar lote de peces',
            'proveedores' => Proveedor::listar(true),
        ]);
    }

    public function guardar(Request $request): RedirectResponse
    {
        $d = [
            'producto_id' => (int) $request->input('producto_id', 0),
            'proveedor_id' => (int) $request->input('proveedor_id', 0),
            'usuario_id' => Auth::id(),
            'fecha_recepcion' => $request->input('fecha_recepcion', date('Y-m-d')),
            'cantidad_inicial' => (int) $request->input('cantidad_inicial', 0),
            'precio_compra' => $request->input('precio_compra'),
            'ph' => $request->input('ph'),
            'temperatura' => $request->input('temperatura'),
            'amoniaco' => $request->input('amoniaco'),
            'nitritos' => $request->input('nitritos'),
            'dureza' => $request->input('dureza'),
            'observaciones' => $request->input('observaciones'),
        ];

        if (! $d['producto_id'] || ! $d['proveedor_id'] || $d['cantidad_inicial'] <= 0) {
            return redirect('/lotes/crear')->with('error', 'Seleccione la especie, el proveedor e indique una cantidad inicial válida.');
        }
        if ($d['ph'] !== '' && $d['ph'] !== null && ($d['ph'] < 0 || $d['ph'] > 14)) {
            return redirect('/lotes/crear')->with('error', 'El pH debe estar en el rango de 0 a 14.');
        }

        try {
            $id = LotePeces::registrar($d);

            return redirect("/lotes/ver/$id")->with('ok', 'Lote registrado; la cantidad se sumó al stock.');
        } catch (Throwable $e) {
            return redirect('/lotes/crear')->with('error', $this->mensajeError($e));
        }
    }

    public function ver(int $id): View|RedirectResponse
    {
        $lote = LotePeces::obtenerCompleto($id);
        if (! $lote) {
            return redirect('/lotes')->with('error', 'El lote no existe.');
        }

        return view('lotes.ver', [
            'titulo' => 'Lote '.$lote->codigo_lote,
            'l' => $lote,
            'tratamientos' => LotePeces::tratamientos($id),
            'retiros' => LotePeces::retiros($id),
        ]);
    }

    /** CDU-10: tratamiento aplicado a un lote (admin). */
    public function guardarTratamiento(Request $request, int $id): RedirectResponse
    {
        $ini = $request->input('fecha_inicio', '');
        $fin = $request->input('fecha_fin', '');
        if ($ini === '') {
            return redirect("/lotes/ver/$id")->with('error', 'La fecha de inicio del tratamiento es obligatoria.');
        }
        if ($fin !== '' && $fin < $ini) {
            return redirect("/lotes/ver/$id")->with('error', 'La fecha de fin no puede ser anterior a la fecha de inicio.');
        }
        if (trim((string) $request->input('producto_aplicado', '')) === '') {
            return redirect("/lotes/ver/$id")->with('error', 'Indique el producto aplicado.');
        }

        try {
            Tratamiento::registrar([
                'lote_id' => $id,
                'usuario_id' => Auth::id(),
                'fecha_inicio' => $ini,
                'fecha_fin' => $fin ?: null,
                'sintomas' => $request->input('sintomas'),
                'producto_aplicado' => $request->input('producto_aplicado'),
                'dosis' => $request->input('dosis'),
                'observaciones' => $request->input('observaciones'),
            ]);

            return redirect("/lotes/ver/$id")->with('ok', 'Tratamiento registrado en el historial del lote.');
        } catch (Throwable $e) {
            return redirect("/lotes/ver/$id")->with('error', $this->mensajeError($e));
        }
    }

    /** CDU-11: retiro de unidades de un lote (vendedor y admin). */
    public function guardarRetiro(Request $request, int $id): RedirectResponse
    {
        $cantidad = (int) $request->input('cantidad', 0);
        if ($cantidad <= 0) {
            return redirect("/lotes/ver/$id")->with('error', 'La cantidad a retirar debe ser mayor que cero.');
        }

        try {
            RetiroLote::registrar([
                'lote_id' => $id,
                'usuario_id' => Auth::id(),
                'cantidad' => $cantidad,
                'observacion' => $request->input('observacion'),
            ]);

            return redirect("/lotes/ver/$id")->with('ok', 'Retiro registrado; el stock se actualizó.');
        } catch (Throwable $e) {
            return redirect("/lotes/ver/$id")->with('error', $this->mensajeError($e));
        }
    }
}
