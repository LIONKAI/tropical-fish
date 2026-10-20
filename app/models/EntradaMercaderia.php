<?php

class EntradaMercaderia extends Model
{
    public function listar(): array
    {
        return $this->db->query(
            "SELECT e.*, pr.nombre AS proveedor, u.nombre AS usuario,
                    (SELECT COUNT(*) FROM detalle_entradas d WHERE d.entrada_id = e.id) AS lineas
               FROM entradas_mercaderia e
               JOIN proveedores pr ON pr.id = e.proveedor_id
               JOIN usuarios u ON u.id = e.usuario_id
              ORDER BY e.fecha DESC"
        )->fetchAll();
    }

    public function obtener(int $id): ?array
    {
        $st = $this->db->prepare(
            "SELECT e.*, pr.nombre AS proveedor, u.nombre AS usuario
               FROM entradas_mercaderia e
               JOIN proveedores pr ON pr.id = e.proveedor_id
               JOIN usuarios u ON u.id = e.usuario_id
              WHERE e.id = :id"
        );
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function detalle(int $id): array
    {
        $st = $this->db->prepare(
            "SELECT d.*, p.codigo, p.nombre, p.unidad
               FROM detalle_entradas d JOIN productos p ON p.id = d.producto_id
              WHERE d.entrada_id = :id"
        );
        $st->execute([':id' => $id]);
        return $st->fetchAll();
    }

    /**
     * Registra la entrada con su detalle en una transacción.
     * Los triggers trg_dent_* actualizan stock y total.
     */
    public function registrar(array $cabecera, array $lineas): int
    {
        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                "INSERT INTO entradas_mercaderia (proveedor_id, usuario_id, nro_documento, observacion)
                 VALUES (:prov, :usr, :doc, :obs)"
            )->execute([
                ':prov' => $cabecera['proveedor_id'],
                ':usr'  => $cabecera['usuario_id'],
                ':doc'  => $cabecera['nro_documento'] ?: null,
                ':obs'  => $cabecera['observacion'] ?: null,
            ]);
            $entradaId = (int) $this->db->lastInsertId();

            $st = $this->db->prepare(
                "INSERT INTO detalle_entradas (entrada_id, producto_id, cantidad, precio_compra, subtotal)
                 VALUES (:ent, :prod, :cant, :precio, :sub)"
            );
            foreach ($lineas as $l) {
                $st->execute([
                    ':ent'    => $entradaId,
                    ':prod'   => $l['producto_id'],
                    ':cant'   => $l['cantidad'],
                    ':precio' => $l['precio_compra'],
                    ':sub'    => $l['cantidad'] * $l['precio_compra'],
                ]);
            }
            $this->db->commit();
            return $entradaId;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
