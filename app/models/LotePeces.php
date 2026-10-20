<?php

class LotePeces extends Model
{
    public function listar(): array
    {
        return $this->db->query(
            "SELECT l.*, p.nombre AS producto, pr.nombre AS proveedor,
                    (l.cantidad_inicial - l.total_retirado) AS disponibles
               FROM lotes_peces l
               JOIN productos p   ON p.id = l.producto_id
               JOIN proveedores pr ON pr.id = l.proveedor_id
              ORDER BY l.fecha_recepcion DESC, l.id DESC"
        )->fetchAll();
    }

    public function obtener(int $id): ?array
    {
        $st = $this->db->prepare(
            "SELECT l.*, p.nombre AS producto, p.codigo AS producto_codigo,
                    pr.nombre AS proveedor, u.nombre AS usuario,
                    (l.cantidad_inicial - l.total_retirado) AS disponibles
               FROM lotes_peces l
               JOIN productos p   ON p.id = l.producto_id
               JOIN proveedores pr ON pr.id = l.proveedor_id
               JOIN usuarios u    ON u.id = l.usuario_id
              WHERE l.id = :id"
        );
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    /** Genera el código de lote: LOT-AAAA-NNN correlativo por año. */
    public function siguienteCodigo(): string
    {
        $anio = date('Y');
        $n = (int) $this->db->query(
            "SELECT COUNT(*) FROM lotes_peces WHERE codigo_lote LIKE 'LOT-$anio-%'"
        )->fetchColumn();
        return sprintf('LOT-%s-%03d', $anio, $n + 1);
    }

    /** Crea el lote; el trigger trg_lote_ai suma el stock. */
    public function registrar(array $d): int
    {
        $st = $this->db->prepare(
            "INSERT INTO lotes_peces
                (codigo_lote, producto_id, proveedor_id, usuario_id,
                 fecha_recepcion, cantidad_inicial, precio_compra,
                 ph, temperatura, amoniaco, nitritos, dureza, observaciones)
             VALUES
                (:cod, :prod, :prov, :usr, :fecha, :cant, :precio,
                 :ph, :temp, :amo, :nit, :dur, :obs)"
        );
        $st->execute([
            ':cod'    => $this->siguienteCodigo(),
            ':prod'   => $d['producto_id'],
            ':prov'   => $d['proveedor_id'],
            ':usr'    => $d['usuario_id'],
            ':fecha'  => $d['fecha_recepcion'],
            ':cant'   => $d['cantidad_inicial'],
            ':precio' => $d['precio_compra'] ?: null,
            ':ph'     => $d['ph'] !== '' && $d['ph'] !== null ? $d['ph'] : null,
            ':temp'   => $d['temperatura'] ?: null,
            ':amo'    => $d['amoniaco'] ?: null,
            ':nit'    => $d['nitritos'] ?: null,
            ':dur'    => $d['dureza'] ?: null,
            ':obs'    => $d['observaciones'] ?: null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function tratamientos(int $loteId): array
    {
        $st = $this->db->prepare(
            "SELECT t.*, u.nombre AS usuario
               FROM tratamientos t JOIN usuarios u ON u.id = t.usuario_id
              WHERE t.lote_id = :id ORDER BY t.fecha_inicio DESC"
        );
        $st->execute([':id' => $loteId]);
        return $st->fetchAll();
    }

    public function retiros(int $loteId): array
    {
        $st = $this->db->prepare(
            "SELECT r.*, u.nombre AS usuario
               FROM retiros_lote r JOIN usuarios u ON u.id = r.usuario_id
              WHERE r.lote_id = :id ORDER BY r.fecha DESC"
        );
        $st->execute([':id' => $loteId]);
        return $st->fetchAll();
    }
}
