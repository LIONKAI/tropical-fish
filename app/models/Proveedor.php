<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Proveedor extends Model
{
    protected $table = 'proveedores';

    public $timestamps = false;

    protected $fillable = ['nombre', 'telefono', 'correo', 'direccion', 'tipo', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public static function listar(bool $soloActivos = false): array
    {
        $q = DB::table('proveedores as pr')
            ->select('pr.*')
            ->selectRaw('(SELECT COUNT(*) FROM productos p WHERE p.proveedor_id = pr.id) AS num_productos')
            ->selectRaw('(SELECT COUNT(*) FROM lotes_peces l WHERE l.proveedor_id = pr.id) AS num_lotes')
            ->orderBy('pr.nombre');
        if ($soloActivos) {
            $q->where('pr.activo', 1);
        }

        return $q->get()->all();
    }

    public static function crearProveedor(array $d): self
    {
        return static::create([
            'nombre' => $d['nombre'],
            'telefono' => $d['telefono'] ?: null,
            'correo' => $d['correo'] ?: null,
            'direccion' => $d['direccion'] ?: null,
            'tipo' => $d['tipo'],
        ]);
    }

    public function actualizarDatos(array $d): void
    {
        $this->fill([
            'nombre' => $d['nombre'],
            'telefono' => $d['telefono'] ?: null,
            'correo' => $d['correo'] ?: null,
            'direccion' => $d['direccion'] ?: null,
            'tipo' => $d['tipo'],
        ]);
        $this->save();
    }

    public function cambiarEstado(bool $activo): void
    {
        $this->activo = $activo;
        $this->save();
    }

    /** Productos y lotes asociados (vista de detalle del proveedor). */
    public static function detalle(int $id): array
    {
        $productos = DB::table('productos as p')
            ->join('categorias as c', 'c.id', '=', 'p.categoria_id')
            ->where('p.proveedor_id', $id)
            ->where('p.activo', 1)
            ->orderBy('p.nombre')
            ->get(['p.codigo', 'p.nombre', 'p.stock', 'p.precio_venta', 'c.nombre as categoria'])
            ->all();

        $lotes = DB::table('lotes_peces as l')
            ->join('productos as p', 'p.id', '=', 'l.producto_id')
            ->where('l.proveedor_id', $id)
            ->orderByDesc('l.fecha_recepcion')
            ->get(['l.codigo_lote', 'l.fecha_recepcion', 'l.cantidad_inicial', 'l.total_retirado', 'p.nombre as producto'])
            ->all();

        return ['productos' => $productos, 'lotes' => $lotes];
    }
}
