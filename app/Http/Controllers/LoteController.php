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
 * Lotes de peces vivos, tratamientos y retiros
 * (CDU-09, CDU-10, HU-10, HU-11, HU-12: RF-13 a RF-16). Esquema v3:
 * código L-AAAA-### por trigger, retiros editables/eliminables.
 */
class LoteController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = [
            'q' => trim((string) $request->query('q', '')),
            'proveedor' => (int) $request->query('proveedor', 0),
            'estado' => $request->query('estado', ''),
        ];

        return view('lotes.index', [
            'titulo' => 'Lotes de peces',
            'lotes' => LotePeces::listar($filtros),
            'filtros' => $filtros,
            'proveedores' => Proveedor::listar(soloActivos: true),
        ]);
    }

    public function crear(): View
    {
        return view('lotes.crear', [
            'titulo' => 'Registrar lote de peces',
            'proveedores' => Proveedor::listar(soloActivos: true),
        ]);
    }

    public function guardar(Request $request): RedirectResponse
    {
        $d = $this->validar($request);
        if (! $d) {
            return redirect('/lotes/crear');
        }
        $d['id_usuario'] = Auth::id();
        try {
            $id = LotePeces::registrar($d);

            return redirect("/lotes/ver/$id")->with('ok', 'Lote registrado; las unidades se sumaron al stock.');
        } catch (Throwable $e) {
            // trigger: categoría no maneja lotes, cantidad inválida, etc.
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

    public function editar(int $id): View|RedirectResponse
    {
        $lote = LotePeces::obtenerCompleto($id);
        if (! $lote) {
            return redirect('/lotes')->with('error', 'El lote no existe.');
        }

        return view('lotes.editar', [
            'titulo' => 'Editar lote '.$lote->codigo_lote,
            'l' => $lote,
            'proveedores' => Proveedor::listar(soloActivos: true),
        ]);
    }

    public function actualizar(Request $request, int $id): RedirectResponse
    {
        $lote = LotePeces::find($id);
        if (! $lote) {
            return redirect('/lotes')->with('error', 'El lote no existe.');
        }
        $d = $this->validar($request);
        if (! $d) {
            return redirect("/lotes/editar/$id");
        }
        try {
            $lote->actualizarDatos($d);

            return redirect("/lotes/ver/$id")->with('ok', 'Lote actualizado; el stock se ajustó por diferencia.');
        } catch (Throwable $e) {
            return redirect("/lotes/editar/$id")->with('error', $this->mensajeError($e));
        }
    }

    /** Cambia estado activo ↔ cerrado (sin tocar stock). */
    public function cambiarEstado(int $id): RedirectResponse
    {
        $lote = LotePeces::find($id);
        if ($lote) {
            $lote->estado = $lote->estado === 'activo' ? 'cerrado' : 'activo';
            $lote->save();

            return redirect("/lotes/ver/$id")->with('ok', 'Estado del lote actualizado.');
        }

        return redirect('/lotes');
    }

    /** Tratamiento con producto del catálogo o texto libre (RF-15). */
    public function guardarTratamiento(Request $request, int $id): RedirectResponse
    {
        $fechaInicio = $request->input('fecha_inicio', '');
        $productoId = (int) $request->input('id_producto', 0);
        $productoTexto = trim((string) $request->input('producto_aplicado', ''));
        if (! $fechaInicio || (! $productoId && $productoTexto === '')) {
            return redirect("/lotes/ver/$id")->with(
                'error',
                'Indique la fecha de inicio y el producto (del catálogo o escrito).'
            );
        }
        try {
            Tratamiento::registrar([
                'id_lote' => $id,
                'id_producto' => $productoId ?: null,
                'producto_aplicado' => $productoTexto !== '' ? $productoTexto : null,
                'id_usuario' => Auth::id(),
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $request->input('fecha_fin'),
                'sintomas' => $request->input('sintomas'),
                'dosis' => $request->input('dosis'),
                'observaciones' => $request->input('observaciones'),
            ]);

            return redirect("/lotes/ver/$id")->with('ok', 'Tratamiento registrado.');
        } catch (Throwable $e) {
            return redirect("/lotes/ver/$id")->with('error', $this->mensajeError($e));
        }
    }

    /** Retiro de unidades del lote; el trigger valida y descuenta stock. */
    public function guardarRetiro(Request $request, int $id): RedirectResponse
    {
        $cantidad = (int) $request->input('cantidad', 0);
        if ($cantidad <= 0) {
            return redirect("/lotes/ver/$id")->with('error', 'La cantidad a retirar debe ser mayor que cero.');
        }
        try {
            RetiroLote::registrar([
                'id_lote' => $id,
                'id_usuario' => Auth::id(),
                'cantidad' => $cantidad,
                'observaciones' => $request->input('observaciones'),
            ]);

            return redirect("/lotes/ver/$id")->with('ok', 'Retiro registrado; las unidades fueron descontadas.');
        } catch (Throwable $e) {
            return redirect("/lotes/ver/$id")->with('error', $this->mensajeError($e));
        }
    }

    /** Corrige la cantidad de un retiro (ajuste por diferencia). */
    public function actualizarRetiro(Request $request, int $id): RedirectResponse
    {
        $retiro = RetiroLote::where('id_retiro', (int) $request->input('id_retiro', 0))
            ->where('id_lote', $id)
            ->first();
        $cantidad = (int) $request->input('cantidad', 0);
        if (! $retiro || $cantidad <= 0) {
            return redirect("/lotes/ver/$id")->with('error', 'Retiro o cantidad inválidos.');
        }
        try {
            $retiro->actualizarCantidad($cantidad, $request->input('observaciones'));

            return redirect("/lotes/ver/$id")->with('ok', 'Retiro actualizado; stock ajustado.');
        } catch (Throwable $e) {
            return redirect("/lotes/ver/$id")->with('error', $this->mensajeError($e));
        }
    }

    /** Elimina un retiro equivocado: devuelve las unidades al lote y al stock. */
    public function eliminarRetiro(Request $request, int $id): RedirectResponse
    {
        $retiro = RetiroLote::where('id_retiro', (int) $request->input('id_retiro', 0))
            ->where('id_lote', $id)
            ->first();
        if (! $retiro) {
            return redirect("/lotes/ver/$id")->with('error', 'El retiro no existe.');
        }
        try {
            $retiro->eliminar();

            return redirect("/lotes/ver/$id")->with('ok', 'Retiro eliminado; las unidades volvieron al stock.');
        } catch (Throwable $e) {
            return redirect("/lotes/ver/$id")->with('error', $this->mensajeError($e));
        }
    }

    private function validar(Request $request): ?array
    {
        $d = [
            'id_producto' => (int) $request->input('id_producto', 0),
            'id_proveedor' => (int) $request->input('id_proveedor', 0),
            'fecha_recepcion' => $request->input('fecha_recepcion', ''),
            'cantidad_inicial' => (int) $request->input('cantidad_inicial', 0),
            'precio_compra' => (float) $request->input('precio_compra', 0),
            'ph_agua' => $request->input('ph_agua'),
            'temperatura_c' => $request->input('temperatura_c'),
            'amoniaco_ppm' => $request->input('amoniaco_ppm'),
            'nitritos_ppm' => $request->input('nitritos_ppm'),
            'dureza_gh' => $request->input('dureza_gh'),
            'observaciones' => $request->input('observaciones'),
        ];
        if (! $d['id_producto'] || ! $d['id_proveedor'] || ! $d['fecha_recepcion']) {
            session()->flash('error', 'Seleccione el pez (producto), el proveedor y la fecha.');

            return null;
        }
        if ($d['cantidad_inicial'] <= 0) {
            session()->flash('error', 'La cantidad inicial debe ser mayor que cero.');

            return null;
        }

        return $d;
    }
}
