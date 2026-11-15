<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Los triggers trg_retiro_* validan cantidades, acumulan
 * cantidad_retirada del lote y ajustan el stock (alta, edición y borrado).
 */
class RetiroLote extends Model
{
    protected $table = 'retiros_lote';

    protected $primaryKey = 'id_retiro';

    public $timestamps = false;

    protected $fillable = ['codigo', 'id_lote', 'id_usuario', 'cantidad', 'observaciones'];

    public static function registrar(array $d): int
    {
        return static::create([
            'codigo' => '',
            'id_lote' => $d['id_lote'],
            'id_usuario' => $d['id_usuario'],
            'cantidad' => $d['cantidad'],
            'observaciones' => $d['observaciones'] ?: null,
        ])->id_retiro;
    }

    /** Edita la cantidad; el trigger revalida y ajusta por diferencia. */
    public function actualizarCantidad(int $cantidad, ?string $observaciones): void
    {
        $this->cantidad = $cantidad;
        $this->observaciones = $observaciones ?: null;
        $this->save();
    }

    /** Elimina el retiro (registro equivocado); devuelve las unidades. */
    public function eliminar(): void
    {
        $this->delete();
    }
}
