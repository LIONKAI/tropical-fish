<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Venta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class VentaController extends Controller
{
    public function index(Request $request)
    {
        $query = Venta::with(['cliente', 'usuario']);

        if ($request->filled('desde')) {
            $query->whereDate('fecha', '>=', $request->desde);
        }
        if ($request->filled('hasta')) {
            $query->whereDate('fecha', '<=', $request->hasta);
        }
        if ($request->filled('forma_pago')) {
            $query->where('forma_pago', $request->forma_pago);
        }
        if ($request->filled('canal')) {
            $query->where('canal', $request->canal);
        }

        // HU-09: total del periodo filtrado (solo ventas registradas, no anuladas)
        $totalPeriodo = (clone $query)->where('estado', 'registrada')->sum('total');

        return view('ventas.index', [
            'ventas' => $query->latest('fecha')->paginate(12)->withQueryString(),
            'totalPeriodo' => $totalPeriodo,
        ]);
    }

    public function create()
    {
        return view('ventas.create', [
            'productos' => Producto::where('estado', 'activo')->orderBy('nombre')->get(['id', 'codigo', 'nombre', 'precio_venta', 'stock_actual']),
            'clientes' => Cliente::where('estado', 'activo')->orderBy('nombre')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $datos = $this->validarVenta($request);
        // HU-08: no vender más de lo disponible (aviso por producto, junto a la línea)
        $this->verificarStock($datos['items']);

        try {
            $venta = DB::transaction(function () use ($datos, $request) {
                $clienteId = $datos['cliente_id'] ?? null;

                if (! $clienteId && ! empty($datos['cliente_nuevo'])) {
                    $clienteId = Cliente::create([
                        'codigo' => Cliente::proximoCodigo(),
                        'nombre' => $datos['cliente_nuevo'],
                        'estado' => 'activo',
                    ])->id;
                }

                $venta = Venta::create([
                    'codigo' => Venta::proximoCodigo(),
                    'fecha' => now(),
                    'usuario_id' => $request->user()->id,
                    'cliente_id' => $clienteId,
                    'forma_pago' => $datos['forma_pago'],
                    'canal' => $datos['canal'],
                ]);

                foreach ($datos['items'] as $item) {
                    $producto = Producto::lockForUpdate()->findOrFail($item['producto_id']);
                    $venta->detalles()->create([
                        'producto_id' => $producto->id,
                        'cantidad' => $item['cantidad'],
                        'precio_unitario' => $producto->precio_venta,
                        'subtotal' => $producto->precio_venta * $item['cantidad'],
                    ]);
                }

                return $venta;
            });
        } catch (\Illuminate\Database\QueryException $e) {
            return back()->withInput()->with('error', $this->mensajeSql($e));
        }

        return redirect()->route('ventas.show', $venta)->with('exito', "Venta {$venta->codigo} registrada por Bs " . number_format($venta->fresh()->total, 2));
    }

    public function show(Venta $venta)
    {
        $venta->load(['cliente', 'usuario', 'detalles.producto']);

        return view('ventas.show', compact('venta'));
    }

    public function edit(Venta $venta)
    {
        if (! $venta->estaRegistrada()) {
            return redirect()->route('ventas.show', $venta)->with('error', 'Solo se pueden editar ventas registradas (no anuladas).');
        }
        $venta->load('detalles.producto');
        $enVenta = $venta->detalles->groupBy('producto_id')->map->sum('cantidad');

        // El stock disponible para la edición incluye lo que esta misma venta ya descontó
        $productos = Producto::where('estado', 'activo')->orWhereIn('id', $enVenta->keys())->orderBy('nombre')
            ->get(['id', 'codigo', 'nombre', 'precio_venta', 'stock_actual'])
            ->each(fn ($p) => $p->stock_actual += $enVenta[$p->id] ?? 0);

        $itemsIniciales = $venta->detalles->map(fn ($d) => [
            'id' => (string) $d->producto_id, 'codigo' => $d->producto->codigo, 'nombre' => $d->producto->nombre,
            'precio' => (float) $d->precio_unitario, 'stock' => $productos->firstWhere('id', $d->producto_id)->stock_actual,
            'cantidad' => $d->cantidad,
        ])->values();

        return view('ventas.create', [
            'venta' => $venta,
            'productos' => $productos,
            'clientes' => Cliente::where('estado', 'activo')->orWhere('id', $venta->cliente_id)->orderBy('nombre')->get(),
            'itemsIniciales' => $itemsIniciales,
        ]);
    }

    /**
     * Edita una venta registrada: repone el stock de las líneas anteriores, borra el detalle
     * y lo vuelve a registrar (los disparadores validan y descuentan el stock de nuevo).
     * Todo ocurre en una transacción; si algo falla, la venta queda como estaba.
     */
    public function update(Request $request, Venta $venta)
    {
        if (! $venta->estaRegistrada()) {
            return redirect()->route('ventas.show', $venta)->with('error', 'Solo se pueden editar ventas registradas (no anuladas).');
        }
        $datos = $this->validarVenta($request);
        // En la edición, lo que esta misma venta ya descontó vuelve a estar disponible
        $this->verificarStock($datos['items'], $venta->detalles->groupBy('producto_id')->map->sum('cantidad')->all());

        try {
            DB::transaction(function () use ($datos, $venta) {
                $preciosAnteriores = $venta->detalles->pluck('precio_unitario', 'producto_id');

                foreach ($venta->detalles as $detalle) {
                    Producto::where('id', $detalle->producto_id)->increment('stock_actual', $detalle->cantidad);
                }
                $venta->detalles()->delete();

                $venta->update([
                    'cliente_id' => $this->resolverCliente($datos),
                    'forma_pago' => $datos['forma_pago'],
                    'canal' => $datos['canal'],
                    'total' => 0,
                    'unidades' => 0,
                ]);

                foreach ($datos['items'] as $item) {
                    $producto = Producto::lockForUpdate()->findOrFail($item['producto_id']);
                    $precio = $preciosAnteriores[$producto->id] ?? $producto->precio_venta;
                    $venta->detalles()->create([
                        'producto_id' => $producto->id,
                        'cantidad' => $item['cantidad'],
                        'precio_unitario' => $precio,
                        'subtotal' => $precio * $item['cantidad'],
                    ]);
                }
            });
        } catch (\Illuminate\Database\QueryException $e) {
            return back()->withInput()->with('error', $this->mensajeSql($e));
        }

        return redirect()->route('ventas.show', $venta)->with('exito', "Venta {$venta->codigo} actualizada. El stock fue ajustado.");
    }

    private function validarVenta(Request $request): array
    {
        $this->normalizar($request, textos: ['cliente_nuevo']);

        return $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.producto_id' => ['required', 'integer', Rule::exists('productos', 'id')],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:100000'],
            'forma_pago' => ['required', 'in:efectivo,qr'],
            'canal' => ['required', 'in:presencial,whatsapp,facebook,tiktok,instagram,otro'],
            'cliente_id' => ['nullable', 'integer', Rule::exists('clientes', 'id')->where('estado', 'activo')],
            'cliente_nuevo' => ['nullable', 'string', 'min:2', 'max:150', 'regex:'.self::PATRON_TEXTO_NOMBRE],
        ], [
            'items.required' => 'Agrega al menos un producto a la venta.',
            'items.min' => 'Agrega al menos un producto a la venta.',
            'items.*.producto_id.exists' => 'Ese producto ya no existe o está desactivado.',
            'items.*.cantidad.min' => 'La cantidad debe ser al menos 1.',
            'items.*.cantidad.integer' => 'La cantidad debe ser un número entero.',
            'forma_pago.required' => 'Selecciona la forma de pago.',
            'canal.required' => 'Selecciona el canal de venta.',
            'cliente_id.exists' => 'El cliente seleccionado no existe o está inactivo.',
            'cliente_nuevo.regex' => 'El nombre del cliente contiene caracteres no permitidos.',
        ]);
    }

    /**
     * Compara lo pedido con el stock real y avisa en la línea correspondiente
     * (antes solo salía "No hay stock suficiente" sin decir de qué producto).
     */
    private function verificarStock(array $items, array $devuelto = []): void
    {
        $pedido = [];
        foreach ($items as $it) {
            $pedido[$it['producto_id']] = ($pedido[$it['producto_id']] ?? 0) + (int) $it['cantidad'];
        }
        $productos = Producto::whereIn('id', array_keys($pedido))->get(['id', 'nombre', 'stock_actual', 'estado'])->keyBy('id');
        $errores = [];
        foreach ($items as $i => $it) {
            $p = $productos[$it['producto_id']] ?? null;
            if (! $p) {
                continue;
            }
            if ($p->estado !== 'activo' && ! isset($devuelto[$p->id])) {
                $errores["items.$i.cantidad"] = "«{$p->nombre}» está desactivado y no se puede vender.";
                continue;
            }
            $disponible = $p->stock_actual + ($devuelto[$p->id] ?? 0);
            if ($pedido[$p->id] > $disponible) {
                $errores["items.$i.cantidad"] = "Stock insuficiente de «{$p->nombre}»: solo hay {$disponible} disponible(s).";
            }
        }
        if ($errores) {
            throw ValidationException::withMessages($errores);
        }
    }

    private function resolverCliente(array $datos): ?int
    {
        $clienteId = $datos['cliente_id'] ?? null;
        if (! $clienteId && ! empty($datos['cliente_nuevo'])) {
            $clienteId = Cliente::create([
                'codigo' => Cliente::proximoCodigo(),
                'nombre' => $datos['cliente_nuevo'],
                'estado' => 'activo',
            ])->id;
        }

        return $clienteId;
    }

    public function anular(Venta $venta)
    {
        if (! $venta->estaRegistrada()) {
            return back()->with('error', 'La venta ya está anulada.');
        }

        DB::transaction(function () use ($venta) {
            foreach ($venta->detalles as $detalle) {
                Producto::where('id', $detalle->producto_id)->increment('stock_actual', $detalle->cantidad);
            }
            $venta->update(['estado' => 'anulada']);
        });

        return back()->with('exito', "Venta {$venta->codigo} anulada. El stock fue repuesto.");
    }

    private function mensajeSql(\Illuminate\Database\QueryException $e): string
    {
        if (str_contains($e->getMessage(), '45000')) {
            return 'No hay stock suficiente para completar la venta.';
        }

        return 'No se pudo registrar la venta. Revisa los datos e inténtalo de nuevo.';
    }
}
