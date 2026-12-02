<?php

namespace App\Http\Controllers;

use App\Models\LotePeces;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\RetiroLote;
use App\Models\Tratamiento;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LoteController extends Controller
{
    public function index(Request $request)
    {
        $query = LotePeces::with(['producto', 'proveedor']);

        if ($buscar = $request->input('buscar')) {
            $query->where(fn ($q) => $q->where('codigo', 'like', "%{$buscar}%")
                ->orWhereHas('producto', fn ($p) => $p->where('nombre', 'like', "%{$buscar}%")->orWhere('codigo', 'like', "%{$buscar}%")));
        }
        if ($request->filled('proveedor')) {
            $query->where('proveedor_id', $request->proveedor);
        }
        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        return view('lotes.index', [
            'lotes' => $query->latest('fecha_recepcion')->paginate(10)->withQueryString(),
            'proveedores' => Proveedor::orderBy('nombre')->get(),
        ]);
    }

    public function create()
    {
        return view('lotes.create', [
            'peces' => Producto::where('estado', 'activo')->whereHas('categoria', fn ($q) => $q->where('maneja_lotes', true))->orderBy('nombre')->get(),
            'proveedores' => Proveedor::where('estado', 'activo')->orderBy('nombre')->get(),
            'proximoCodigo' => LotePeces::proximoCodigo(),
        ]);
    }

    public function store(Request $request)
    {
        $datos = $this->validarLote($request);

        try {
            $lote = DB::transaction(function () use ($datos) {
                return LotePeces::create($datos + [
                    'codigo' => LotePeces::proximoCodigo(),
                    'estado' => 'activo',
                ]);
            });
        } catch (\Illuminate\Database\QueryException $e) {
            return back()->withInput()->with('error', $this->mensajeSql($e));
        }

        return redirect()->route('lotes.show', $lote)->with('exito', "Lote {$lote->codigo} registrado. La cantidad se sumó al stock.");
    }

    public function show(LotePeces $lote)
    {
        $lote->load(['producto', 'proveedor', 'tratamientos' => fn ($q) => $q->latest('fecha_inicio'), 'retiros' => fn ($q) => $q->latest('fecha')->with('usuario')]);

        return view('lotes.show', compact('lote'));
    }

    public function edit(LotePeces $lote)
    {
        return view('lotes.edit', [
            'lote' => $lote,
            'peces' => Producto::whereHas('categoria', fn ($q) => $q->where('maneja_lotes', true))->orderBy('nombre')->get(),
            'proveedores' => Proveedor::where('estado', 'activo')->orderBy('nombre')->get(),
        ]);
    }

    // Editar ajusta el stock si cambia la cantidad inicial
    public function update(Request $request, LotePeces $lote)
    {
        $datos = $this->validarLote($request);

        // El stock se ajusta sobre la especie del lote: cambiarla dejaría mal ambos productos
        if ((int) $datos['producto_id'] !== $lote->producto_id) {
            return back()->withInput()->withErrors(['producto_id' => 'No se puede cambiar la especie de un lote ya registrado. Elimínalo y regístralo de nuevo.']);
        }
        if ($datos['cantidad_inicial'] < $lote->total_retirado) {
            return back()->withInput()->withErrors(['cantidad_inicial' => "La cantidad inicial no puede ser menor que las unidades ya retiradas ({$lote->total_retirado})."]);
        }
        $reduccion = $lote->cantidad_inicial - $datos['cantidad_inicial'];
        if ($reduccion > 0 && $reduccion > $lote->producto->stock_actual) {
            return back()->withInput()->withErrors(['cantidad_inicial' => "No se puede reducir tanto: parte de esos peces ya se vendió (stock actual: {$lote->producto->stock_actual})."]);
        }

        try {
            DB::transaction(function () use ($datos, $lote) {
                $diferencia = $datos['cantidad_inicial'] - $lote->cantidad_inicial;
                if ($diferencia !== 0) {
                    Producto::where('id', $lote->producto_id)->increment('stock_actual', $diferencia);
                }
                $lote->update($datos);
            });
        } catch (\Illuminate\Database\QueryException $e) {
            return back()->withInput()->with('error', $this->mensajeSql($e));
        }

        return redirect()->route('lotes.show', $lote)->with('exito', "Lote {$lote->codigo} actualizado.");
    }

    // Solo se puede eliminar si no tiene retiros ni tratamientos; revierte el stock
    public function destroy(LotePeces $lote)
    {
        if (! $lote->puedeEliminarse()) {
            return back()->with('error', "El lote {$lote->codigo} tiene retiros o tratamientos registrados y no puede eliminarse.");
        }

        $disponibles = $lote->disponibles();
        $producto = $lote->producto;

        if ($producto->stock_actual < $disponibles) {
            return back()->with('error', 'No se puede eliminar: parte del stock del lote ya fue vendido.');
        }

        DB::transaction(function () use ($lote, $producto, $disponibles) {
            $producto->decrement('stock_actual', $disponibles);
            $lote->delete();
        });

        return redirect()->route('lotes.index')->with('exito', "Lote {$lote->codigo} eliminado y stock revertido.");
    }

    public function registrarTratamiento(Request $request, LotePeces $lote)
    {
        $datos = $this->validarTratamiento($request);

        $lote->tratamientos()->create($datos);
        $lote->update(['estado' => 'en_tratamiento']);

        return back()->with('exito', 'Tratamiento registrado en el lote.');
    }

    public function registrarRetiro(Request $request, LotePeces $lote)
    {
        $disponibles = $lote->disponibles();
        $datos = $request->validate([
            'cantidad' => ['required', 'integer', 'min:1', 'max:'.max(1, $disponibles)],
            'observacion' => ['nullable', 'string', 'max:200'],
        ], [
            'cantidad.required' => 'Indica cuántas unidades se retiran.',
            'cantidad.min' => 'La cantidad a retirar debe ser al menos 1.',
            'cantidad.max' => "No puedes retirar más de las {$disponibles} unidad(es) disponibles en el lote.",
        ]);

        try {
            DB::transaction(function () use ($datos, $lote, $request) {
                $lote->retiros()->create([
                    'usuario_id' => $request->user()->id,
                    'fecha' => now(),
                    'cantidad' => $datos['cantidad'],
                    'observacion' => $datos['observacion'] ?? null,
                ]);

                $lote->refresh();
                if ($lote->disponibles() === 0) {
                    $lote->update(['estado' => 'agotado']);
                }
            });
        } catch (\Illuminate\Database\QueryException $e) {
            return back()->with('error', $this->mensajeSql($e));
        }

        return back()->with('exito', 'Retiro registrado. El stock fue descontado.');
    }

    public function editarTratamiento(LotePeces $lote, Tratamiento $tratamiento)
    {
        abort_unless($tratamiento->lote_id === $lote->id, 404);

        return view('lotes.tratamiento-edit', compact('lote', 'tratamiento'));
    }

    public function actualizarTratamiento(Request $request, LotePeces $lote, Tratamiento $tratamiento)
    {
        abort_unless($tratamiento->lote_id === $lote->id, 404);
        $tratamiento->update($this->validarTratamiento($request));

        return redirect()->route('lotes.show', $lote)->with('exito', 'Tratamiento actualizado.');
    }

    public function eliminarTratamiento(LotePeces $lote, Tratamiento $tratamiento)
    {
        abort_unless($tratamiento->lote_id === $lote->id, 404);
        $tratamiento->delete();

        // Si ya no quedan tratamientos, el lote vuelve a estar activo
        if ($lote->estado === 'en_tratamiento' && ! $lote->tratamientos()->exists()) {
            $lote->update(['estado' => $lote->disponibles() > 0 ? 'activo' : 'agotado']);
        }

        return back()->with('exito', 'Tratamiento eliminado.');
    }

    public function editarRetiro(LotePeces $lote, RetiroLote $retiro)
    {
        abort_unless($retiro->lote_id === $lote->id, 404);

        return view('lotes.retiro-edit', compact('lote', 'retiro'));
    }

    /**
     * Corrige la cantidad de un retiro: ajusta por diferencia las unidades retiradas
     * del lote y el stock del producto, dentro de una transacción.
     */
    public function actualizarRetiro(Request $request, LotePeces $lote, RetiroLote $retiro)
    {
        abort_unless($retiro->lote_id === $lote->id, 404);
        $datos = $request->validate([
            'cantidad' => ['required', 'integer', 'min:1', 'max:100000'],
            'observacion' => ['nullable', 'string', 'max:200'],
        ], ['cantidad.min' => 'La cantidad debe ser al menos 1.', 'cantidad.integer' => 'La cantidad debe ser un número entero.']);

        $error = DB::transaction(function () use ($datos, $lote, $retiro) {
            $lote = LotePeces::lockForUpdate()->findOrFail($lote->id);
            $producto = Producto::lockForUpdate()->findOrFail($lote->producto_id);
            $diferencia = $datos['cantidad'] - $retiro->cantidad;

            if ($diferencia > 0 && ($diferencia > $lote->disponibles() || $diferencia > $producto->stock_actual)) {
                return 'No se puede retirar más unidades de las disponibles en el lote ('.$lote->disponibles().').';
            }

            $retiro->update($datos);
            $lote->update(['total_retirado' => $lote->total_retirado + $diferencia]);
            $producto->update(['stock_actual' => $producto->stock_actual - $diferencia]);
            $this->ajustarEstadoPorDisponibles($lote->refresh());

            return null;
        });

        if ($error) {
            return back()->withInput()->withErrors(['cantidad' => $error]);
        }

        return redirect()->route('lotes.show', $lote)->with('exito', 'Retiro actualizado. El stock fue ajustado.');
    }

    public function eliminarRetiro(LotePeces $lote, RetiroLote $retiro)
    {
        abort_unless($retiro->lote_id === $lote->id, 404);

        DB::transaction(function () use ($lote, $retiro) {
            $lote = LotePeces::lockForUpdate()->findOrFail($lote->id);
            $producto = Producto::lockForUpdate()->findOrFail($lote->producto_id);

            $lote->update(['total_retirado' => max(0, $lote->total_retirado - $retiro->cantidad)]);
            $producto->update(['stock_actual' => $producto->stock_actual + $retiro->cantidad]);
            $retiro->delete();
            $this->ajustarEstadoPorDisponibles($lote->refresh());
        });

        return back()->with('exito', 'Retiro eliminado. Las unidades volvieron al stock.');
    }

    private function ajustarEstadoPorDisponibles(LotePeces $lote): void
    {
        if ($lote->disponibles() === 0 && in_array($lote->estado, ['activo', 'en_tratamiento'])) {
            $lote->update(['estado' => 'agotado']);
        } elseif ($lote->disponibles() > 0 && $lote->estado === 'agotado') {
            $lote->update(['estado' => 'activo']);
        }
    }

    private function validarTratamiento(Request $request): array
    {
        $this->normalizar($request, textos: ['producto', 'dosis']);

        return $request->validate([
            'fecha_inicio' => ['required', 'date', 'before_or_equal:today'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
            'sintomas' => ['nullable', 'string', 'max:1000'],
            'producto' => ['required', 'string', 'max:150'],
            'dosis' => ['nullable', 'string', 'max:100'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ], [
            'fecha_inicio.before_or_equal' => 'La fecha de inicio no puede ser posterior a hoy.',
            'fecha_fin.after_or_equal' => 'La fecha de fin no puede ser anterior a la de inicio.',
            'producto.required' => 'Indica el producto aplicado.',
        ]);
    }

    public function cambiarEstado(Request $request, LotePeces $lote)
    {
        $request->validate(['estado' => ['required', Rule::in(['activo', 'en_tratamiento', 'agotado', 'cerrado'])]]);
        $lote->update(['estado' => $request->estado]);

        return back()->with('exito', "Estado del lote actualizado a {$lote->estado}.");
    }

    private function validarLote(Request $request): array
    {
        foreach (['precio_compra', 'ph', 'temperatura', 'amoniaco', 'nitritos', 'dureza'] as $c) {
            if (is_string($v = $request->input($c))) {
                $request->merge([$c => str_replace(',', '.', trim($v))]);
            }
        }

        return $request->validate([
            'producto_id' => ['required', 'integer', function ($attr, $valor, $fail) {
                $esPez = Producto::where('id', $valor)->whereHas('categoria', fn ($q) => $q->where('maneja_lotes', true))->exists();
                if (! $esPez) {
                    $fail('Selecciona una especie de una categoría de peces (manejada por lotes).');
                }
            }],
            'proveedor_id' => ['required', 'integer', Rule::exists('proveedores', 'id')->where('estado', 'activo')],
            'fecha_recepcion' => ['required', 'date', 'before_or_equal:today'],
            'cantidad_inicial' => ['required', 'integer', 'min:1', 'max:100000'],
            'precio_compra' => ['nullable', 'numeric', 'min:0', 'max:99999999', 'decimal:0,2'],
            'ph' => ['nullable', 'numeric', 'min:0', 'max:14', 'decimal:0,2'],
            'temperatura' => ['nullable', 'numeric', 'min:0', 'max:45', 'decimal:0,1'],
            'amoniaco' => ['nullable', 'numeric', 'min:0', 'max:100', 'decimal:0,3'],
            'nitritos' => ['nullable', 'numeric', 'min:0', 'max:100', 'decimal:0,3'],
            'dureza' => ['nullable', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ], [
            'producto_id.required' => 'Selecciona la especie (pez).',
            'proveedor_id.required' => 'Selecciona el proveedor.',
            'proveedor_id.exists' => 'El proveedor seleccionado no existe o está inactivo.',
            'fecha_recepcion.required' => 'Indica la fecha de recepción.',
            'fecha_recepcion.before_or_equal' => 'La fecha de recepción no puede ser posterior a hoy.',
            'cantidad_inicial.required' => 'Indica cuántos peces llegaron.',
            'cantidad_inicial.min' => 'La cantidad inicial debe ser al menos 1.',
            'cantidad_inicial.integer' => 'La cantidad inicial debe ser un número entero.',
            'ph.min' => 'El pH debe estar en el rango 0–14.',
            'ph.max' => 'El pH debe estar en el rango 0–14.',
            'temperatura.max' => 'La temperatura no puede ser mayor a 45 °C.',
            'temperatura.min' => 'La temperatura no puede ser negativa.',
        ]);
    }

    private function mensajeSql(\Illuminate\Database\QueryException $e): string
    {
        if (str_contains($e->getMessage(), '45000') && preg_match('/45000: (.+?)($| in | at )/s', $e->getMessage(), $m)) {
            return trim($m[1]);
        }

        return 'No se pudo completar la operación. Revisa los datos e inténtalo de nuevo.';
    }
}
