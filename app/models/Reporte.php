<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;

/**
 * Consultas de reportes sobre las vistas de la base de datos
 * (RF-02, RF-12, RF-17, RF-18, RF-19). No es una tabla: usa el
 * query builder directamente.
 */
class Reporte
{
    /** Productos más vendidos, con filtro opcional por periodo (RF-17). */
    public static function masVendidos(?string $desde = null, ?string $hasta = null): array
    {
        $q = DB::table('detalle_ventas as dv')
            ->join('ventas as v', 'v.id', '=', 'dv.venta_id')
            ->join('productos as p', 'p.id', '=', 'dv.producto_id')
            ->join('categorias as c', 'c.id', '=', 'p.categoria_id')
            ->select('p.codigo', 'p.nombre', 'c.nombre as categoria')
            ->selectRaw('SUM(dv.cantidad) AS unidades_vendidas')
            ->selectRaw('COUNT(DISTINCT dv.venta_id) AS numero_ventas')
            ->selectRaw('SUM(dv.subtotal) AS monto_total')
            ->groupBy('p.id', 'p.codigo', 'p.nombre', 'c.nombre')
            ->orderByDesc('unidades_vendidas')
            ->limit(100);
        if ($desde) {
            $q->whereDate('v.fecha', '>=', $desde);
        }
        if ($hasta) {
            $q->whereDate('v.fecha', '<=', $hasta);
        }

        return $q->get()->all();
    }

    /** Stock crítico (RF-02, RF-18). */
    public static function stockCritico(): array
    {
        return DB::table('v_stock_critico')->get()->all();
    }

    /** Historial de ventas con filtros (RF-12). */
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

        return $q->orderByDesc('fecha')->get()->all();
    }

    /** Unidades retiradas por lote (RF-19). */
    public static function retirosPorLote(): array
    {
        return DB::table('v_retiros_por_lote')->get()->all();
    }

    /** Productos con control especial / SENASAG (RF-07). */
    public static function controlEspecial(): array
    {
        return DB::table('v_productos_control_especial')->get()->all();
    }
}
