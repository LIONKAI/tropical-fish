<?php

class Proveedor extends Model
{
    public function listar(bool $soloActivos = false): array
    {
        $sql = "SELECT pr.*,
                       (SELECT COUNT(*) FROM productos p WHERE p.proveedor_id = pr.id) AS num_productos,
                       (SELECT COUNT(*) FROM lotes_peces l WHERE l.proveedor_id = pr.id) AS num_lotes
                  FROM proveedores pr"
             . ($soloActivos ? " WHERE pr.activo = 1" : "")
             . " ORDER BY pr.nombre";
        return $this->db->query($sql)->fetchAll();
    }

    public function obtener(int $id): ?array
    {
        $st = $this->db->prepare("SELECT * FROM proveedores WHERE id = :id");
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function crear(array $d): int
    {
        $st = $this->db->prepare(
            "INSERT INTO proveedores (nombre, telefono, correo, direccion, tipo)
             VALUES (:nombre, :telefono, :correo, :direccion, :tipo)"
        );
        $st->execute([
            ':nombre'    => $d['nombre'],
            ':telefono'  => $d['telefono'] ?: null,
            ':correo'    => $d['correo'] ?: null,
            ':direccion' => $d['direccion'] ?: null,
            ':tipo'      => $d['tipo'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, array $d): void
    {
        $this->db->prepare(
            "UPDATE proveedores SET nombre = :nombre, telefono = :telefono,
                    correo = :correo, direccion = :direccion, tipo = :tipo
             WHERE id = :id"
        )->execute([
            ':nombre'    => $d['nombre'],
            ':telefono'  => $d['telefono'] ?: null,
            ':correo'    => $d['correo'] ?: null,
            ':direccion' => $d['direccion'] ?: null,
            ':tipo'      => $d['tipo'],
            ':id'        => $id,
        ]);
    }

    public function cambiarEstado(int $id, bool $activo): void
    {
        $this->db->prepare("UPDATE proveedores SET activo = :a WHERE id = :id")
            ->execute([':a' => $activo ? 1 : 0, ':id' => $id]);
    }

    /** Productos y lotes asociados (vista de detalle del proveedor). */
    public function detalle(int $id): array
    {
        $st = $this->db->prepare(
            "SELECT p.codigo, p.nombre, p.stock, p.precio_venta, c.nombre AS categoria
               FROM productos p JOIN categorias c ON c.id = p.categoria_id
              WHERE p.proveedor_id = :id AND p.activo = 1 ORDER BY p.nombre"
        );
        $st->execute([':id' => $id]);
        $productos = $st->fetchAll();

        $st = $this->db->prepare(
            "SELECT l.codigo_lote, l.fecha_recepcion, l.cantidad_inicial,
                    l.total_retirado, p.nombre AS producto
               FROM lotes_peces l JOIN productos p ON p.id = l.producto_id
              WHERE l.proveedor_id = :id ORDER BY l.fecha_recepcion DESC"
        );
        $st->execute([':id' => $id]);
        return ['productos' => $productos, 'lotes' => $st->fetchAll()];
    }
}
