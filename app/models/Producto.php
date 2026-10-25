<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Producto extends Model
{
    protected $table = 'productos';

    public $timestamps = false;

    protected $fillable = [
        'codigo', 'nombre', 'categoria_id', 'proveedor_id', 'unidad',
        'precio_compra', 'precio_venta', 'stock', 'stock_minimo',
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

    public static function listar(string $busqueda = '', bool $incluirInactivos = false): array
    {
        $q = DB::table('productos as p')
            ->join('categorias as c', 'c.id', '=', 'p.categoria_id')
            ->leftJoin('proveedores as pr', 'pr.id', '=', 'p.proveedor_id')
            ->select('p.*', 'c.nombre as categoria', 'c.maneja_lotes', 'pr.nombre as proveedor')
            ->orderBy('p.nombre');
        if (! $incluirInactivos) {
            $q->where('p.activo', 1);
        }
        if ($busqueda !== '') {
            $q->where(function ($w) use ($busqueda) {
                $w->where('p.nombre', 'like', "%{$busqueda}%")
                    ->orWhere('p.codigo', 'like', "%{$busqueda}%");
            });
        }

        return $q->get()->all();
    }

    public static function obtenerConCategoria(int $id): ?object
    {
        return DB::table('productos as p')
            ->join('categorias as c', 'c.id', '=', 'p.categoria_id')
            ->where('p.id', $id)
            ->first(['p.*', 'c.maneja_lotes']);
    }

    public static function existeCodigo(string $codigo, int $excluirId = 0): bool
    {
        return static::where('codigo', $codigo)->where('id', '!=', $excluirId)->exists();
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
            ->join('categorias as c', 'c.id', '=', 'p.categoria_id')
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
            ->get(['p.id', 'p.codigo', 'p.nombre', 'p.stock', 'p.precio_venta', 'p.unidad', 'c.maneja_lotes'])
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
            'categoria_id' => $d['categoria_id'],
            'proveedor_id' => $d['proveedor_id'] ?: null,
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
