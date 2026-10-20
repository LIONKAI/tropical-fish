<?php

class Reporte extends Model
{
    /** Productos más vendidos, con filtro opcional por periodo (RF-17). */
    public function masVendidos(?string $desde = null, ?string $hasta = null): array
    {
        $sql = "SELECT p.codigo, p.nombre, c.nombre AS categoria,
                       SUM(dv.cantidad)            AS unidades_vendidas,
                       COUNT(DISTINCT dv.venta_id) AS numero_ventas,
                       SUM(dv.subtotal)            AS monto_total
                  FROM detalle_ventas dv
                  JOIN ventas v     ON v.id = dv.venta_id
                  JOIN productos p  ON p.id = dv.producto_id
                  JOIN categorias c ON c.id = p.categoria_id
                 WHERE 1=1";
        $p = [];
        if ($desde) { $sql .= " AND DATE(v.fecha) >= :desde"; $p[':desde'] = $desde; }
        if ($hasta) { $sql .= " AND DATE(v.fecha) <= :hasta"; $p[':hasta'] = $hasta; }
        $sql .= " GROUP BY p.id, p.codigo, p.nombre, c.nombre
                  ORDER BY unidades_vendidas DESC LIMIT 100";
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return $st->fetchAll();
    }

    /** Stock crítico (RF-02, RF-18). */
    public function stockCritico(): array
    {
        return $this->db->query("SELECT * FROM v_stock_critico")->fetchAll();
    }

    /** Historial de ventas con filtros (RF-12). */
    public function historialVentas(array $filtros): array
    {
        $sql = "SELECT * FROM v_historial_ventas WHERE 1=1";
        $p = [];
        if (!empty($filtros['desde'])) {
            $sql .= " AND dia >= :desde";
            $p[':desde'] = $filtros['desde'];
        }
        if (!empty($filtros['hasta'])) {
            $sql .= " AND dia <= :hasta";
            $p[':hasta'] = $filtros['hasta'];
        }
        if (!empty($filtros['forma_pago'])) {
            $sql .= " AND forma_pago = :pago";
            $p[':pago'] = $filtros['forma_pago'];
        }
        if (!empty($filtros['canal'])) {
            $sql .= " AND canal = :canal";
            $p[':canal'] = $filtros['canal'];
        }
        $sql .= " ORDER BY fecha DESC";
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return $st->fetchAll();
    }

    /** Unidades retiradas por lote (RF-19). */
    public function retirosPorLote(): array
    {
        return $this->db->query("SELECT * FROM v_retiros_por_lote")->fetchAll();
    }

    /** Productos con control especial / SENASAG (RF-07). */
    public function controlEspecial(): array
    {
        return $this->db->query("SELECT * FROM v_productos_control_especial")->fetchAll();
    }
}
