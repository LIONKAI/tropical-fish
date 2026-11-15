<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Proveedor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;

/**
 * Catálogo de productos y categorías
 * (CDU-03, HU-03, HU-07: RF-01, RF-05, RF-07). Esquema v3.
 */
class ProductoController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = [
            'q' => trim((string) $request->query('q', '')),
            'categoria' => (int) $request->query('categoria', 0),
            'proveedor' => (int) $request->query('proveedor', 0),
            'critico' => $request->boolean('critico'),
            'incluir_inactivos' => Auth::user()->esAdmin(),
        ];

        return view('productos.index', [
            'titulo' => 'Inventario de productos',
            'productos' => Producto::listar($filtros),
            'filtros' => $filtros,
            'categorias' => Categoria::listar(),
            'proveedores' => Proveedor::listar(soloActivos: true),
        ]);
    }

    public function crear(): View
    {
        return view('productos.form', [
            'titulo' => 'Nuevo producto',
            'p' => null,
            'categorias' => Categoria::listar(true),
            'proveedores' => Proveedor::listar(soloActivos: true),
        ]);
    }

    public function guardar(Request $request): RedirectResponse
    {
        $d = $this->validar($request);
        if (! $d) {
            return redirect('/productos/crear');
        }
        if ($d['codigo'] !== '' && Producto::existeCodigo($d['codigo'])) {
            return redirect('/productos/crear')->with('error', 'El código de producto ya existe.');
        }
        try {
            Producto::crearProducto($d);

            return redirect('/productos')->with('ok', 'Producto registrado correctamente.');
        } catch (Throwable $e) {
            return redirect('/productos/crear')->with('error', $this->mensajeError($e));
        }
    }

    public function editar(int $id): View|RedirectResponse
    {
        $p = Producto::obtenerConCategoria($id);
        if (! $p) {
            return redirect('/productos')->with('error', 'El producto no existe.');
        }

        return view('productos.form', [
            'titulo' => 'Editar producto',
            'p' => $p,
            'categorias' => Categoria::listar(true),
            'proveedores' => Proveedor::listar(soloActivos: true),
        ]);
    }

    public function actualizar(Request $request, int $id): RedirectResponse
    {
        $d = $this->validar($request);
        if (! $d) {
            return redirect("/productos/editar/$id");
        }
        if ($d['codigo'] !== '' && Producto::existeCodigo($d['codigo'], $id)) {
            return redirect("/productos/editar/$id")->with('error', 'El código de producto ya existe en otro producto.');
        }
        try {
            Producto::findOrFail($id)->actualizarDatos($d);

            return redirect('/productos')->with('ok', 'Producto actualizado.');
        } catch (Throwable $e) {
            return redirect("/productos/editar/$id")->with('error', $this->mensajeError($e));
        }
    }

    public function cambiarEstado(int $id): RedirectResponse
    {
        $p = Producto::find($id);
        if ($p) {
            $p->cambiarEstado(! $p->activo);

            return redirect('/productos')->with('ok', $p->activo ? 'Producto activado.' : 'Producto desactivado.');
        }

        return redirect('/productos');
    }

    /**
     * Eliminación física: solo si no tiene dependencias (FK RESTRICT).
     * Si las tiene, sugiere desactivar (CRUD completo, retroalimentación docente).
     */
    public function eliminar(int $id): RedirectResponse
    {
        $p = Producto::find($id);
        if (! $p) {
            return redirect('/productos')->with('error', 'El producto no existe.');
        }
        try {
            $p->delete();

            return redirect('/productos')->with('ok', 'Producto eliminado definitivamente.');
        } catch (Throwable $e) {
            return redirect('/productos')->with(
                'error',
                'No se puede eliminar: el producto tiene movimientos registrados. Desactívelo en su lugar.'
            );
        }
    }

    /** Alta rápida de categoría desde el inventario (admin). */
    public function guardarCategoria(Request $request): RedirectResponse
    {
        $nombre = trim((string) $request->input('nombre', ''));
        if ($nombre === '') {
            return redirect('/productos')->with('error', 'El nombre de la categoría es obligatorio.');
        }
        try {
            Categoria::crearCategoria(
                $nombre,
                $request->boolean('maneja_lotes'),
                $request->input('descripcion')
            );

            return redirect('/productos')->with('ok', 'Categoría registrada.');
        } catch (Throwable $e) {
            return redirect('/productos')->with('error', $this->mensajeError($e));
        }
    }

    public function estadoCategoria(Request $request, int $id): RedirectResponse
    {
        $c = Categoria::find($id);
        if ($c) {
            $c->cambiarEstado($request->input('activo') === '1');
        }

        return redirect('/productos')->with('ok', 'Categoría actualizada.');
    }

    /** Búsqueda JSON para los selectores de ventas, entradas y lotes. */
    public function buscarJson(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $tipo = $request->query('tipo', '');

        return response()->json(Producto::buscar(
            $q,
            soloPeces: $tipo === 'peces',
            sinPeces: $tipo === 'no-peces'
        ));
    }

    private function validar(Request $request): ?array
    {
        $d = [
            'codigo' => trim((string) $request->input('codigo', '')),
            'nombre' => trim((string) $request->input('nombre', '')),
            'descripcion' => $request->input('descripcion'),
            'id_categoria' => (int) $request->input('id_categoria', 0),
            'id_proveedor' => (int) $request->input('id_proveedor', 0) ?: null,
            'unidad' => trim((string) $request->input('unidad', 'unidad')),
            'precio_compra' => (float) $request->input('precio_compra', 0),
            'precio_venta' => (float) $request->input('precio_venta', 0),
            'stock_minimo' => (int) $request->input('stock_minimo', 0),
            'control_especial' => $request->input('control_especial'),
            'nota_control' => $request->input('nota_control'),
            'fecha_vencimiento' => $request->input('fecha_vencimiento'),
        ];
        if ($d['nombre'] === '' || ! $d['id_categoria']) {
            session()->flash('error', 'Nombre y categoría son obligatorios.');

            return null;
        }
        if ($d['precio_compra'] < 0 || $d['precio_venta'] < 0 || $d['stock_minimo'] < 0) {
            session()->flash('error', 'Los precios y el stock mínimo no pueden ser negativos.');

            return null;
        }

        return $d;
    }
}
