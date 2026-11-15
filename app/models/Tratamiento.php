<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tratamiento extends Model
{
    protected $table = 'tratamientos';

    protected $primaryKey = 'id_tratamiento';

    public $timestamps = false;

    protected $fillable = [
        'codigo', 'id_lote', 'id_producto', 'producto_aplicado', 'id_usuario',
        'fecha_inicio', 'fecha_fin', 'sintomas', 'dosis', 'observaciones',
    ];

    /**
     * El trigger exige producto del catálogo (id_producto) o texto libre
     * (producto_aplicado) y genera el código TRT-##### si llega vacío.
     */
    public static function registrar(array $d): int
    {
        return static::create([
            'codigo' => '',
            'id_lote' => $d['id_lote'],
            'id_producto' => $d['id_producto'] ?: null,
            'producto_aplicado' => $d['producto_aplicado'] ?: null,
            'id_usuario' => $d['id_usuario'],
            'fecha_inicio' => $d['fecha_inicio'],
            'fecha_fin' => $d['fecha_fin'] ?: null,
            'sintomas' => $d['sintomas'] ?: null,
            'dosis' => $d['dosis'] ?: null,
            'observaciones' => $d['observaciones'] ?: null,
        ])->id_tratamiento;
    }
}
