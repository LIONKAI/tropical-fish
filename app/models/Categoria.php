<?php

class Categoria extends Model
{
    public function listar(bool $soloActivas = false): array
    {
        $sql = "SELECT * FROM categorias" . ($soloActivas ? " WHERE activo = 1" : "") . " ORDER BY nombre";
        return $this->db->query($sql)->fetchAll();
    }

    public function crear(string $nombre, bool $manejaLotes): int
    {
        $st = $this->db->prepare(
            "INSERT INTO categorias (nombre, maneja_lotes) VALUES (:n, :m)"
        );
        $st->execute([':n' => $nombre, ':m' => $manejaLotes ? 1 : 0]);
        return (int) $this->db->lastInsertId();
    }

    public function cambiarEstado(int $id, bool $activo): void
    {
        $this->db->prepare("UPDATE categorias SET activo = :a WHERE id = :id")
            ->execute([':a' => $activo ? 1 : 0, ':id' => $id]);
    }
}
