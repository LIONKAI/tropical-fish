<?php

class Producto extends Model
{
    public function listar(string $busqueda = '', bool $incluirInactivos = false): array
    {
        $sql = "SELECT p.*, c.nombre AS categoria, c.maneja_lotes, pr.nombre AS proveedor
                  FROM productos p
                  JOIN categorias c ON c.id = p.categoria_id
                  LEFT JOIN proveedores pr ON pr.id = p.proveedor_id
                 WHERE 1=1";
        $p = [];
        if (!$incluirInactivos) {
            $sql .= " AND p.activo = 1";
        }
        if ($busqueda !== '') {
            $sql .= " AND (p.nombre LIKE :b1 OR p.codigo LIKE :b2)";
            $p[':b1'] = "%$busqueda%";
            $p[':b2'] = "%$busqueda%";
        }
        $sql .= " ORDER BY p.nombre";
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return $st->fetchAll();
    }

    public function obtener(int $id): ?array
    {
        $st = $this->db->prepare(
            "SELECT p.*, c.maneja_lotes FROM productos p
              JOIN categorias c ON c.id = p.categoria_id
             WHERE p.id = :id"
        );
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function existeCodigo(string $codigo, int $excluirId = 0): bool
    {
        $st = $this->db->prepare(
            "SELECT COUNT(*) FROM productos WHERE codigo = :c AND id != :id"
        );
        $st->execute([':c' => $codigo, ':id' => $excluirId]);
        return $st->fetchColumn() > 0;
    }

    public function crear(array $d): int
    {
        $st = $this->db->prepare(
            "INSERT INTO productos
                (codigo, nombre, categoria_id, proveedor_id, unidad,
                 precio_compra, precio_venta, stock_minimo,
                 control_especial, nota_control, fecha_vencimiento)
             VALUES
                (:codigo, :nombre, :categoria, :proveedor, :unidad,
                 :pcompra, :pventa, :smin,
                 :cesp, :nota, :venc)"
        );
        $st->execute($this->params($d));
        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, array $d): void
    {
        $p = $this->params($d);
        $p[':id'] = $id;
        $this->db->prepare(
            "UPDATE productos SET
                codigo = :codigo, nombre = :nombre, categoria_id = :categoria,
                proveedor_id = :proveedor, unidad = :unidad,
                precio_compra = :pcompra, precio_venta = :pventa,
                stock_minimo = :smin, control_especial = :cesp,
                nota_control = :nota, fecha_vencimiento = :venc
             WHERE id = :id"
        )->execute($p);
    }

    public function cambiarEstado(int $id, bool $activo): void
    {
        $this->db->prepare("UPDATE productos SET activo = :a WHERE id = :id")
            ->execute([':a' => $activo ? 1 : 0, ':id' => $id]);
    }

    /** Búsqueda ligera para el selector de ventas/entradas (JSON). */
    public function buscar(string $q, bool $soloPeces = false, bool $sinPeces = false): array
    {
        $sql = "SELECT p.id, p.codigo, p.nombre, p.stock, p.precio_venta,
                       p.unidad, c.maneja_lotes
                  FROM productos p JOIN categorias c ON c.id = p.categoria_id
                 WHERE p.activo = 1
                   AND (p.nombre LIKE :q1 OR p.codigo LIKE :q2)";
        if ($soloPeces) $sql .= " AND c.maneja_lotes = 1";
        if ($sinPeces)  $sql .= " AND c.maneja_lotes = 0";
        $sql .= " ORDER BY p.nombre LIMIT 15";
        $st = $this->db->prepare($sql);
        $st->execute([':q1' => "%$q%", ':q2' => "%$q%"]);
        return $st->fetchAll();
    }

    public function contarStockCritico(): int
    {
        return (int) $this->db->query(
            "SELECT COUNT(*) FROM v_stock_critico"
        )->fetchColumn();
    }

    private function params(array $d): array
    {
        return [
            ':codigo'    => $d['codigo'],
            ':nombre'    => $d['nombre'],
            ':categoria' => $d['categoria_id'],
            ':proveedor' => $d['proveedor_id'] ?: null,
            ':unidad'    => $d['unidad'] ?: 'unidad',
            ':pcompra'   => $d['precio_compra'] ?: 0,
            ':pventa'    => $d['precio_venta'] ?: 0,
            ':smin'      => $d['stock_minimo'] ?: 0,
            ':cesp'      => !empty($d['control_especial']) ? 1 : 0,
            ':nota'      => $d['nota_control'] ?: null,
            ':venc'      => $d['fecha_vencimiento'] ?: null,
        ];
    }
}
