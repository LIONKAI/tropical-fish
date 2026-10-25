<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tratamiento extends Model
{
    protected $table = 'tratamientos';

    public $timestamps = false;

    protected $fillable = [
        'lote_id', 'usuario_id', 'fecha_inicio', 'fecha_fin',
        'sintomas', 'producto_aplicado', 'dosis', 'observaciones',
    ];

    public static function registrar(array $d): int
    {
        return static::create([
            'lote_id' => $d['lote_id'],
            'usuario_id' => $d['usuario_id'],
            'fecha_inicio' => $d['fecha_inicio'],
            'fecha_fin' => $d['fecha_fin'] ?: null,
            'sintomas' => $d['sintomas'] ?: null,
            'producto_aplicado' => $d['producto_aplicado'],
            'dosis' => $d['dosis'] ?: null,
            'observaciones' => $d['observaciones'] ?: null,
        ])->id;
    }
}
