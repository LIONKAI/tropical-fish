<?php

class Tratamiento extends Model
{
    public function registrar(array $d): int
    {
        $st = $this->db->prepare(
            "INSERT INTO tratamientos
                (lote_id, usuario_id, fecha_inicio, fecha_fin,
                 sintomas, producto_aplicado, dosis, observaciones)
             VALUES
                (:lote, :usr, :ini, :fin, :sint, :prod, :dosis, :obs)"
        );
        $st->execute([
            ':lote'  => $d['lote_id'],
            ':usr'   => $d['usuario_id'],
            ':ini'   => $d['fecha_inicio'],
            ':fin'   => $d['fecha_fin'] ?: null,
            ':sint'  => $d['sintomas'] ?: null,
            ':prod'  => $d['producto_aplicado'],
            ':dosis' => $d['dosis'] ?: null,
            ':obs'   => $d['observaciones'] ?: null,
        ]);
        return (int) $this->db->lastInsertId();
    }
}
