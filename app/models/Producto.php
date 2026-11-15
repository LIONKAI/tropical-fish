<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Producto extends Model
{
    protected $table = 'productos';

    protected $primaryKey = 'id_producto';

    public $timestamps = false;

    protected $fillable = [
        'codigo', 'nombre', 'descripcion', 'id_categoria', 'id_proveedor', 'unidad',
        'precio_compra', 'precio_venta', 'stock_actual', 'stock_minimo',
        'control_especial', 'nota_control', 'fecha_vencimiento', 'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'control_especial' => 'boolean',
            'fecha_vencimiento' => 'date',
        ];
    }

    public static function listar(array $filtros = []): array
    {
        $q = DB::table('productos as p')
            ->join('categorias as c', 'c.id_categoria', '=', 'p.id_categoria')
            ->leftJoin('proveedores as pr', 'pr.id_proveedor', '=', 'p.id_proveedor')
            ->select('p.*', 'c.nombre as categoria', 'c.maneja_lotes',
                'pr.codigo as codigo_proveedor', 'pr.nombre as proveedor')
            ->orderBy('p.nombre');
        if (empty($filtros['incluir_inactivos'])) {
            $q->where('p.activo', 1);
        }
        if (! empty($filtros['q'])) {
            $b = $filtros['q'];
            $q->where(function ($w) use ($b) {
                $w->where('p.nombre', 'like', "%{$b}%")
                    ->orWhere('p.codigo', 'like', "%{$b}%");
            });
        }
        if (! empty($filtros['categoria'])) {
            $q->where('p.id_categoria', $filtros['categoria']);
        }
        if (! empty($filtros['proveedor'])) {
            $q->where('p.id_proveedor', $filtros['proveedor']);
        }
        if (! empty($filtros['critico'])) {
            $q->whereColumn('p.stock_actual', '<=', 'p.stock_minimo');
        }

        return $q->get()->all();
    }

    public static function obtenerConCategoria(int $id): ?object
    {
        return DB::table('productos as p')
            ->join('categorias as c', 'c.id_categoria', '=', 'p.id_categoria')
            ->where('p.id_producto', $id)
            ->first(['p.*', 'c.maneja_lotes']);
    }

    public static function existeCodigo(string $codigo, int $excluirId = 0): bool
    {
        return static::where('codigo', $codigo)->where('id_producto', '!=', $excluirId)->exists();
    }

    public static function crearProducto(array $d): self
    {
        return static::create(static::atributos($d));
    }

    public function actualizarDatos(array $d): void
    {
        $this->fill(static::atributos($d));
        $this->save();
    }

    public function cambiarEstado(bool $activo): void
    {
        $this->activo = $activo;
        $this->save();
    }

    /** Búsqueda ligera para los selectores de ventas/entradas/lotes (JSON). */
    public static function buscar(string $q, bool $soloPeces = false, bool $sinPeces = false): array
    {
        $query = DB::table('productos as p')
            ->join('categorias as c', 'c.id_categoria', '=', 'p.id_categoria')
            ->where('p.activo', 1)
            ->where(function ($w) use ($q) {
                $w->where('p.nombre', 'like', "%{$q}%")
                    ->orWhere('p.codigo', 'like', "%{$q}%");
            });
        if ($soloPeces) {
            $query->where('c.maneja_lotes', 1);
        }
        if ($sinPeces) {
            $query->where('c.maneja_lotes', 0);
        }

        return $query->orderBy('p.nombre')
            ->limit(15)
            ->get(['p.id_producto', 'p.codigo', 'p.nombre', 'p.stock_actual',
                'p.precio_venta', 'p.unidad', 'c.maneja_lotes'])
            ->all();
    }

    public static function contarStockCritico(): int
    {
        return (int) DB::table('v_stock_critico')->count();
    }

    private static function atributos(array $d): array
    {
        return [
            'codigo' => $d['codigo'],
            'nombre' => $d['nombre'],
            'descripcion' => $d['descripcion'] ?: null,
            'id_categoria' => $d['id_categoria'],
            'id_proveedor' => $d['id_proveedor'] ?: null,
            'unidad' => $d['unidad'] ?: 'unidad',
            'precio_compra' => $d['precio_compra'] ?: 0,
            'precio_venta' => $d['precio_venta'] ?: 0,
            'stock_minimo' => $d['stock_minimo'] ?: 0,
            'control_especial' => ! empty($d['control_especial']) ? 1 : 0,
            'nota_control' => $d['nota_control'] ?: null,
            'fecha_vencimiento' => $d['fecha_vencimiento'] ?: null,
        ];
    }
}
