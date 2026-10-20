<?php

class Venta extends Model
{
    /**
     * Registra la venta dentro de una transacción (RF-08 a RF-11).
     * Si un producto no tiene stock, el trigger trg_detventa_bi
     * lanza error y se revierte todo: nunca queda una venta a medias.
     */
    public function registrar(array $cabecera, array $lineas): int
    {
        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                "INSERT INTO ventas (usuario_id, cliente_id, forma_pago, canal)
                 VALUES (:usr, :cli, :pago, :canal)"
            )->execute([
                ':usr'   => $cabecera['usuario_id'],
                ':cli'   => $cabecera['cliente_id'] ?: null,
                ':pago'  => $cabecera['forma_pago'],
                ':canal' => $cabecera['canal'],
            ]);
            $ventaId = (int) $this->db->lastInsertId();

            $st = $this->db->prepare(
                "INSERT INTO detalle_ventas (venta_id, producto_id, cantidad, precio_unitario, subtotal)
                 VALUES (:vta, :prod, :cant, :precio, :sub)"
            );
            foreach ($lineas as $l) {
                $st->execute([
                    ':vta'    => $ventaId,
                    ':prod'   => $l['producto_id'],
                    ':cant'   => $l['cantidad'],
                    ':precio' => $l['precio_unitario'],
                    ':sub'    => $l['cantidad'] * $l['precio_unitario'],
                ]);
            }
            $this->db->commit();
            return $ventaId;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function listar(array $filtros = []): array
    {
        $sql = "SELECT v.*, u.nombre AS usuario, cl.nombre AS cliente,
                       (SELECT COUNT(*) FROM detalle_ventas d WHERE d.venta_id = v.id) AS lineas
                  FROM ventas v
                  JOIN usuarios u ON u.id = v.usuario_id
                  LEFT JOIN clientes cl ON cl.id = v.cliente_id
                 WHERE 1=1";
        $p = [];
        if (!empty($filtros['desde'])) {
            $sql .= " AND DATE(v.fecha) >= :desde";
            $p[':desde'] = $filtros['desde'];
        }
        if (!empty($filtros['hasta'])) {
            $sql .= " AND DATE(v.fecha) <= :hasta";
            $p[':hasta'] = $filtros['hasta'];
        }
        if (!empty($filtros['forma_pago'])) {
            $sql .= " AND v.forma_pago = :pago";
            $p[':pago'] = $filtros['forma_pago'];
        }
        if (!empty($filtros['canal'])) {
            $sql .= " AND v.canal = :canal";
            $p[':canal'] = $filtros['canal'];
        }
        $sql .= " ORDER BY v.fecha DESC LIMIT 500";
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return $st->fetchAll();
    }

    public function obtener(int $id): ?array
    {
        $st = $this->db->prepare(
            "SELECT v.*, u.nombre AS usuario, cl.nombre AS cliente, cl.telefono AS cliente_telefono
               FROM ventas v
               JOIN usuarios u ON u.id = v.usuario_id
               LEFT JOIN clientes cl ON cl.id = v.cliente_id
              WHERE v.id = :id"
        );
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function detalle(int $id): array
    {
        $st = $this->db->prepare(
            "SELECT d.*, p.codigo, p.nombre, p.unidad
               FROM detalle_ventas d JOIN productos p ON p.id = d.producto_id
              WHERE d.venta_id = :id"
        );
        $st->execute([':id' => $id]);
        return $st->fetchAll();
    }

    public function totalDelDia(): float
    {
        return (float) $this->db->query(
            "SELECT IFNULL(SUM(total),0) FROM ventas WHERE DATE(fecha) = CURDATE()"
        )->fetchColumn();
    }

    public function ventasDelMes(): array
    {
        return $this->db->query(
            "SELECT COUNT(*) AS numero, IFNULL(SUM(total),0) AS monto
               FROM ventas
              WHERE DATE_FORMAT(fecha,'%Y-%m') = DATE_FORMAT(NOW(),'%Y-%m')"
        )->fetch();
    }
}
