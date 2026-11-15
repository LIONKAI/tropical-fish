<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Proveedor extends Model
{
    protected $table = 'proveedores';

    protected $primaryKey = 'id_proveedor';

    public $timestamps = false;

    protected $fillable = [
        'codigo', 'nit', 'nombre', 'contacto', 'telefono',
        'email', 'direccion', 'tipo', 'activo',
    ];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public static function listar(string $busqueda = '', string $tipo = '', bool $soloActivos = false): array
    {
        $q = DB::table('proveedores as pr')
            ->select('pr.*')
            ->selectRaw('(SELECT COUNT(*) FROM productos p WHERE p.id_proveedor = pr.id_proveedor) AS num_productos')
            ->selectRaw('(SELECT COUNT(*) FROM lotes_peces l WHERE l.id_proveedor = pr.id_proveedor) AS num_lotes')
            ->orderBy('pr.nombre');
        if ($soloActivos) {
            $q->where('pr.activo', 1);
        }
        if ($busqueda !== '') {
            $q->where(function ($w) use ($busqueda) {
                $w->where('pr.nombre', 'like', "%{$busqueda}%")
                    ->orWhere('pr.codigo', 'like', "%{$busqueda}%")
                    ->orWhere('pr.nit', 'like', "%{$busqueda}%");
            });
        }
        if (in_array($tipo, ['fijo', 'eventual'], true)) {
            $q->where('pr.tipo', $tipo);
        }

        return $q->get()->all();
    }

    public static function crearProveedor(array $d): self
    {
        return static::create(static::atributos($d) + ['codigo' => '']);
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

    /** Productos y lotes asociados (vista de detalle del proveedor). */
    public static function detalle(int $id): array
    {
        $productos = DB::table('productos as p')
            ->join('categorias as c', 'c.id_categoria', '=', 'p.id_categoria')
            ->where('p.id_proveedor', $id)
            ->where('p.activo', 1)
            ->orderBy('p.nombre')
            ->get(['p.codigo', 'p.nombre', 'p.stock_actual', 'p.precio_venta', 'c.nombre as categoria'])
            ->all();

        $lotes = DB::table('lotes_peces as l')
            ->join('productos as p', 'p.id_producto', '=', 'l.id_producto')
            ->where('l.id_proveedor', $id)
            ->orderByDesc('l.fecha_recepcion')
            ->get(['l.codigo_lote', 'l.fecha_recepcion', 'l.cantidad_inicial', 'l.cantidad_retirada', 'p.nombre as producto'])
            ->all();

        return ['productos' => $productos, 'lotes' => $lotes];
    }

    private static function atributos(array $d): array
    {
        return [
            'nit' => $d['nit'] ?: null,
            'nombre' => $d['nombre'],
            'contacto' => $d['contacto'] ?: null,
            'telefono' => $d['telefono'] ?: null,
            'email' => $d['email'] ?: null,
            'direccion' => $d['direccion'] ?: null,
            'tipo' => $d['tipo'],
        ];
    }
}
