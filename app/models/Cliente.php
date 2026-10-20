<?php

class Cliente extends Model
{
    public function listar(): array
    {
        return $this->db->query(
            "SELECT c.*,
                    (SELECT COUNT(*) FROM ventas v WHERE v.cliente_id = c.id) AS num_ventas
               FROM clientes c ORDER BY c.nombre"
        )->fetchAll();
    }

    public function buscar(string $q): array
    {
        $st = $this->db->prepare(
            "SELECT id, nombre, telefono FROM clientes
              WHERE nombre LIKE :q1 OR telefono LIKE :q2
              ORDER BY nombre LIMIT 10"
        );
        $st->execute([':q1' => "%$q%", ':q2' => "%$q%"]);
        return $st->fetchAll();
    }

    public function crear(string $nombre, ?string $telefono = null): int
    {
        $st = $this->db->prepare(
            "INSERT INTO clientes (nombre, telefono) VALUES (:n, :t)"
        );
        $st->execute([':n' => $nombre, ':t' => $telefono]);
        return (int) $this->db->lastInsertId();
    }
}
