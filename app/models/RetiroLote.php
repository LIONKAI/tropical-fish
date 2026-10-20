<?php

class RetiroLote extends Model
{
    /**
     * Registra el retiro; los triggers trg_retiro_* validan
     * cantidades, acumulan el total del lote y descuentan stock.
     */
    public function registrar(array $d): int
    {
        $st = $this->db->prepare(
            "INSERT INTO retiros_lote (lote_id, usuario_id, cantidad, observacion)
             VALUES (:lote, :usr, :cant, :obs)"
        );
        $st->execute([
            ':lote' => $d['lote_id'],
            ':usr'  => $d['usuario_id'],
            ':cant' => $d['cantidad'],
            ':obs'  => $d['observacion'] ?: null,
        ]);
        return (int) $this->db->lastInsertId();
    }
}
