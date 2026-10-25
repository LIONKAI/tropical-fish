<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Venta extends Model
{
    protected $table = 'ventas';

    public $timestamps = false;

    protected $fillable = ['usuario_id', 'cliente_id', 'forma_pago', 'canal', 'total'];

    /**
     * Registra la venta dentro de una transacción (RF-08 a RF-11).
     * Si un producto no tiene stock, el trigger trg_detventa_bi
     * lanza error y se revierte todo: nunca queda una venta a medias.
     */
    public static function registrar(array $cabecera, array $lineas): int
    {
        return DB::transaction(function () use ($cabecera, $lineas) {
            $ventaId = DB::table('ventas')->insertGetId([
                'usuario_id' => $cabecera['usuario_id'],
                'cliente_id' => $cabecera['cliente_id'] ?: null,
                'forma_pago' => $cabecera['forma_pago'],
                'canal' => $cabecera['canal'],
            ]);

            foreach ($lineas as $l) {
                DB::table('detalle_ventas')->insert([
                    'venta_id' => $ventaId,
                    'producto_id' => $l['producto_id'],
                    'cantidad' => $l['cantidad'],
                    'precio_unitario' => $l['precio_unitario'],
                    'subtotal' => $l['cantidad'] * $l['precio_unitario'],
                ]);
            }

            return $ventaId;
        });
    }

    public static function listar(array $filtros = []): array
    {
        $q = DB::table('ventas as v')
            ->join('usuarios as u', 'u.id', '=', 'v.usuario_id')
            ->leftJoin('clientes as cl', 'cl.id', '=', 'v.cliente_id')
            ->select('v.*', 'u.nombre as usuario', 'cl.nombre as cliente')
            ->selectRaw('(SELECT COUNT(*) FROM detalle_ventas d WHERE d.venta_id = v.id) AS lineas');
        if (! empty($filtros['desde'])) {
            $q->whereDate('v.fecha', '>=', $filtros['desde']);
        }
        if (! empty($filtros['hasta'])) {
            $q->whereDate('v.fecha', '<=', $filtros['hasta']);
        }
        if (! empty($filtros['forma_pago'])) {
            $q->where('v.forma_pago', $filtros['forma_pago']);
        }
        if (! empty($filtros['canal'])) {
            $q->where('v.canal', $filtros['canal']);
        }

        return $q->orderByDesc('v.fecha')->limit(500)->get()->all();
    }

    public static function obtenerCompleta(int $id): ?object
    {
        return DB::table('ventas as v')
            ->join('usuarios as u', 'u.id', '=', 'v.usuario_id')
            ->leftJoin('clientes as cl', 'cl.id', '=', 'v.cliente_id')
            ->where('v.id', $id)
            ->first(['v.*', 'u.nombre as usuario', 'cl.nombre as cliente', 'cl.telefono as cliente_telefono']);
    }

    public static function detalle(int $id): array
    {
        return DB::table('detalle_ventas as d')
            ->join('productos as p', 'p.id', '=', 'd.producto_id')
            ->where('d.venta_id', $id)
            ->get(['d.*', 'p.codigo', 'p.nombre', 'p.unidad'])
            ->all();
    }

    public static function totalDelDia(): float
    {
        return (float) DB::table('ventas')->whereDate('fecha', today())->sum('total');
    }

    public static function ventasDelMes(): object
    {
        return DB::table('ventas')
            ->whereRaw("DATE_FORMAT(fecha,'%Y-%m') = DATE_FORMAT(NOW(),'%Y-%m')")
            ->selectRaw('COUNT(*) AS numero, IFNULL(SUM(total),0) AS monto')
            ->first();
    }
}
