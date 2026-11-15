<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;

/**
 * Consultas de reportes sobre las vistas de la base de datos
 * (RF-02, RF-12, RF-17, RF-18, RF-19). Esquema v3: las vistas
 * excluyen ventas anuladas donde aplica y exponen los códigos.
 */
class Reporte
{
    /** Productos más vendidos (RF-17). La vista ya filtra ventas vigentes. */
    public static function masVendidos(?string $desde = null, ?string $hasta = null): array
    {
        $q = DB::table('v_productos_mas_vendidos')
            ->orderByDesc('unidades_vendidas');
        if ($desde || $hasta) {
            $q = DB::table('detalle_ventas as dv')
                ->join('ventas as v', 'v.id_venta', '=', 'dv.id_venta')
                ->join('productos as p', 'p.id_producto', '=', 'dv.id_producto')
                ->join('categorias as c', 'c.id_categoria', '=', 'p.id_categoria')
                ->where('v.estado', 'registrada')
                ->select('p.codigo', 'p.nombre', 'c.nombre as categoria')
                ->selectRaw('SUM(dv.cantidad) AS unidades_vendidas')
                ->selectRaw('COUNT(DISTINCT dv.id_venta) AS nro_ventas')
                ->selectRaw('SUM(dv.subtotal) AS monto_vendido')
                ->groupBy('p.id_producto', 'p.codigo', 'p.nombre', 'c.nombre')
                ->orderByDesc('unidades_vendidas')
                ->limit(100);
            if ($desde) {
                $q->whereDate('v.fecha_venta', '>=', $desde);
            }
            if ($hasta) {
                $q->whereDate('v.fecha_venta', '<=', $hasta);
            }
        }

        return $q->get()->all();
    }

    /** Stock crítico (RF-02, RF-18). */
    public static function stockCritico(): array
    {
        return DB::table('v_stock_critico')->orderBy('nombre')->get()->all();
    }

    /** Historial de ventas con filtros por día/estado/pago/canal (RF-12). */
    public static function historialVentas(array $filtros): array
    {
        $q = DB::table('v_historial_ventas');
        if (! empty($filtros['desde'])) {
            $q->where('dia', '>=', $filtros['desde']);
        }
        if (! empty($filtros['hasta'])) {
            $q->where('dia', '<=', $filtros['hasta']);
        }
        if (! empty($filtros['forma_pago'])) {
            $q->where('forma_pago', $filtros['forma_pago']);
        }
        if (! empty($filtros['canal'])) {
            $q->where('canal', $filtros['canal']);
        }
        if (! empty($filtros['estado'])) {
            $q->where('estado', $filtros['estado']);
        }

        return $q->orderByDesc('fecha_venta')->get()->all();
    }

    /** Unidades retiradas por lote (RF-19). */
    public static function retirosPorLote(): array
    {
        return DB::table('v_retiros_por_lote')->get()->all();
    }

    /** Productos con control especial / SENASAG, por vencimiento (RF-07). */
    public static function controlEspecial(): array
    {
        return DB::table('v_productos_control_especial')
            ->orderByRaw('fecha_vencimiento IS NULL, fecha_vencimiento')
            ->get()
            ->all();
    }
}
