<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Los triggers trg_retiro_* validan cantidades, acumulan
 * el total del lote y descuentan el stock.
 */
class RetiroLote extends Model
{
    protected $table = 'retiros_lote';

    public $timestamps = false;

    protected $fillable = ['lote_id', 'usuario_id', 'cantidad', 'observacion'];

    public static function registrar(array $d): int
    {
        return static::create([
            'lote_id' => $d['lote_id'],
            'usuario_id' => $d['usuario_id'],
            'cantidad' => $d['cantidad'],
            'observacion' => $d['observacion'] ?: null,
        ])->id;
    }
}
