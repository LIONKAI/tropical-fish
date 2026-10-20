<?php

class Usuario extends Model
{
    public function buscarPorUsuario(string $usuario): ?array
    {
        $st = $this->db->prepare("SELECT * FROM usuarios WHERE usuario = :u");
        $st->execute([':u' => $usuario]);
        return $st->fetch() ?: null;
    }

    public function listar(): array
    {
        return $this->db->query(
            "SELECT id, nombre, usuario, rol, activo, ultimo_acceso, creado_en
               FROM usuarios ORDER BY nombre"
        )->fetchAll();
    }

    public function obtener(int $id): ?array
    {
        $st = $this->db->prepare("SELECT * FROM usuarios WHERE id = :id");
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function crear(array $d): int
    {
        $st = $this->db->prepare(
            "INSERT INTO usuarios (nombre, usuario, clave_hash, rol)
             VALUES (:nombre, :usuario, :hash, :rol)"
        );
        $st->execute([
            ':nombre'  => $d['nombre'],
            ':usuario' => $d['usuario'],
            ':hash'    => password_hash($d['clave'], PASSWORD_BCRYPT),
            ':rol'     => $d['rol'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, array $d): void
    {
        $sql = "UPDATE usuarios SET nombre = :nombre, usuario = :usuario, rol = :rol";
        $p = [':nombre' => $d['nombre'], ':usuario' => $d['usuario'], ':rol' => $d['rol'], ':id' => $id];
        if (!empty($d['clave'])) {
            $sql .= ", clave_hash = :hash";
            $p[':hash'] = password_hash($d['clave'], PASSWORD_BCRYPT);
        }
        $sql .= " WHERE id = :id";
        $this->db->prepare($sql)->execute($p);
    }

    public function cambiarEstado(int $id, bool $activo): void
    {
        $this->db->prepare("UPDATE usuarios SET activo = :a WHERE id = :id")
            ->execute([':a' => $activo ? 1 : 0, ':id' => $id]);
        if (!$activo) {
            $this->db->prepare("DELETE FROM sesiones WHERE usuario_id = :id")
                ->execute([':id' => $id]);
        }
    }

    public function marcarAcceso(int $id): void
    {
        $this->db->prepare("UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = :id")
            ->execute([':id' => $id]);
    }

    public function sesionesActivas(): array
    {
        return $this->db->query(
            "SELECT s.id, s.ip, s.ultima_actividad, s.creado_en, u.nombre, u.usuario
               FROM sesiones s JOIN usuarios u ON u.id = s.usuario_id
              ORDER BY s.ultima_actividad DESC"
        )->fetchAll();
    }
}
