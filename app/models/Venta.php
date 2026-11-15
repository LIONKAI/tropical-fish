<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Venta extends Model
{
    protected $table = 'ventas';

    protected $primaryKey = 'id_venta';

    public $timestamps = false;

    protected $fillable = [
        'codigo', 'id_usuario', 'id_cliente', 'forma_pago', 'canal', 'total',
        'observaciones', 'estado', 'motivo_anulacion', 'id_usuario_anula',
    ];

    /**
     * Registra la venta dentro de una transacción (RF-08 a RF-11).
     * Si un producto no tiene stock, el trigger trg_detventa_bi
     * lanza error y se revierte todo: nunca queda una venta a medias.
     * El código VEN-##### y el total los generan los triggers.
     */
    public static function registrar(array $cabecera, array $lineas): int
    {
        return DB::transaction(function () use ($cabecera, $lineas) {
            $ventaId = DB::table('ventas')->insertGetId([
                'codigo' => '',
                'id_usuario' => $cabecera['id_usuario'],
                'id_cliente' => $cabecera['id_cliente'] ?: null,
                'forma_pago' => $cabecera['forma_pago'],
                'canal' => $cabecera['canal'],
                'observaciones' => $cabecera['observaciones'] ?: null,
            ]);

            foreach ($lineas as $l) {
                DB::table('detalle_ventas')->insert([
                    'id_venta' => $ventaId,
                    'id_producto' => $l['id_producto'],
                    'cantidad' => $l['cantidad'],
                    'precio_unitario' => $l['precio_unitario'],
                ]);
            }

            return $ventaId;
        });
    }

    public static function listar(array $filtros = []): array
    {
        $q = DB::table('ventas as v')
            ->join('usuarios as u', 'u.id_usuario', '=', 'v.id_usuario')
            ->leftJoin('clientes as cl', 'cl.id_cliente', '=', 'v.id_cliente')
            ->select('v.*', 'u.nombre_completo as usuario', 'cl.nombre as cliente', 'cl.codigo as codigo_cliente')
            ->selectRaw('(SELECT COUNT(*) FROM detalle_ventas d WHERE d.id_venta = v.id_venta) AS items');
        if (! empty($filtros['desde'])) {
            $q->whereDate('v.fecha_venta', '>=', $filtros['desde']);
        }
        if (! empty($filtros['hasta'])) {
            $q->whereDate('v.fecha_venta', '<=', $filtros['hasta']);
        }
        if (! empty($filtros['forma_pago'])) {
            $q->where('v.forma_pago', $filtros['forma_pago']);
        }
        if (! empty($filtros['canal'])) {
            $q->where('v.canal', $filtros['canal']);
        }
        if (! empty($filtros['estado'])) {
            $q->where('v.estado', $filtros['estado']);
        }

        return $q->orderByDesc('v.fecha_venta')->limit(500)->get()->all();
    }

    public static function obtenerCompleta(int $id): ?object
    {
        return DB::table('ventas as v')
            ->join('usuarios as u', 'u.id_usuario', '=', 'v.id_usuario')
            ->leftJoin('clientes as cl', 'cl.id_cliente', '=', 'v.id_cliente')
            ->where('v.id_venta', $id)
            ->first(['v.*', 'u.nombre_completo as usuario', 'u.usuario as usuario_login',
                'cl.codigo as codigo_cliente', 'cl.nombre as cliente', 'cl.ci_nit as cliente_ci',
                'cl.telefono as cliente_telefono']);
    }

    public static function detalle(int $id): array
    {
        return DB::table('detalle_ventas as d')
            ->join('productos as p', 'p.id_producto', '=', 'd.id_producto')
            ->where('d.id_venta', $id)
            ->get(['d.*', 'p.codigo', 'p.nombre', 'p.unidad', 'p.stock_actual'])
            ->all();
    }

    /** Anula la venta: el trigger devuelve el stock de todas las líneas. */
    public static function anular(int $id, string $motivo, int $usuarioAnula): void
    {
        DB::table('ventas')->where('id_venta', $id)->update([
            'estado' => 'anulada',
            'motivo_anulacion' => $motivo,
            'id_usuario_anula' => $usuarioAnula,
        ]);
    }

    public static function resumenDelDia(): object
    {
        return DB::table('ventas')
            ->whereDate('fecha_venta', today())
            ->where('estado', 'registrada')
            ->selectRaw('COUNT(*) AS numero, IFNULL(SUM(total),0) AS monto')
            ->first();
    }

    public static function ventasDelMes(): object
    {
        return DB::table('ventas')
            ->whereRaw("DATE_FORMAT(fecha_venta,'%Y-%m') = DATE_FORMAT(NOW(),'%Y-%m')")
            ->where('estado', 'registrada')
            ->selectRaw('COUNT(*) AS numero, IFNULL(SUM(total),0) AS monto')
            ->first();
    }

    /** Últimas N ventas vigentes para el panel (código, cliente, pago, total). */
    public static function ultimas(int $limite = 5): array
    {
        return DB::table('ventas as v')
            ->leftJoin('clientes as cl', 'cl.id_cliente', '=', 'v.id_cliente')
            ->where('v.estado', 'registrada')
            ->orderByDesc('v.fecha_venta')
            ->limit($limite)
            ->get(['v.id_venta', 'v.codigo', 'v.fecha_venta', 'v.forma_pago', 'v.total',
                'cl.nombre as cliente'])
            ->all();
    }
}
