<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class LotePeces extends Model
{
    protected $table = 'lotes_peces';

    protected $primaryKey = 'id_lote';

    public $timestamps = false;

    protected $fillable = [
        'codigo_lote', 'id_producto', 'id_proveedor', 'id_usuario',
        'fecha_recepcion', 'cantidad_inicial', 'cantidad_retirada', 'precio_compra',
        'ph_agua', 'temperatura_c', 'amoniaco_ppm', 'nitritos_ppm', 'dureza_gh',
        'observaciones', 'estado',
    ];

    public static function listar(array $filtros = []): array
    {
        $q = DB::table('v_lotes');
        if (! empty($filtros['q'])) {
            $b = $filtros['q'];
            $q->where(function ($w) use ($b) {
                $w->where('codigo_lote', 'like', "%{$b}%")
                    ->orWhere('especie', 'like', "%{$b}%")
                    ->orWhere('codigo_producto', 'like', "%{$b}%");
            });
        }
        if (! empty($filtros['proveedor'])) {
            $q->where('proveedor', DB::table('proveedores')->where('id_proveedor', $filtros['proveedor'])->value('nombre'));
        }
        if (($filtros['estado'] ?? '') === 'tratamiento') {
            $q->where('en_tratamiento', 1);
        } elseif (($filtros['estado'] ?? '') === 'agotados') {
            $q->where('disponibles', 0);
        } elseif (($filtros['estado'] ?? '') === 'activos') {
            $q->where('estado', 'activo')->where('disponibles', '>', 0);
        }

        return $q->orderByDesc('fecha_recepcion')->orderByDesc('id_lote')->get()->all();
    }

    public static function obtenerCompleto(int $id): ?object
    {
        return DB::table('lotes_peces as l')
            ->join('productos as p', 'p.id_producto', '=', 'l.id_producto')
            ->join('proveedores as pr', 'pr.id_proveedor', '=', 'l.id_proveedor')
            ->join('usuarios as u', 'u.id_usuario', '=', 'l.id_usuario')
            ->select('l.*', 'p.nombre as producto', 'p.codigo as producto_codigo',
                'pr.nombre as proveedor', 'pr.codigo as codigo_proveedor',
                'u.nombre_completo as usuario')
            ->selectRaw('(l.cantidad_inicial - l.cantidad_retirada) AS disponibles')
            ->where('l.id_lote', $id)
            ->first();
    }

    /** Crea el lote; los triggers generan el código L-AAAA-### y suman stock. */
    public static function registrar(array $d): int
    {
        return static::create([
            'codigo_lote' => '',
            'id_producto' => $d['id_producto'],
            'id_proveedor' => $d['id_proveedor'],
            'id_usuario' => $d['id_usuario'],
            'fecha_recepcion' => $d['fecha_recepcion'],
            'cantidad_inicial' => $d['cantidad_inicial'],
            'precio_compra' => $d['precio_compra'] ?: 0,
            'ph_agua' => $d['ph_agua'] !== '' && $d['ph_agua'] !== null ? $d['ph_agua'] : null,
            'temperatura_c' => $d['temperatura_c'] ?: null,
            'amoniaco_ppm' => $d['amoniaco_ppm'] ?: null,
            'nitritos_ppm' => $d['nitritos_ppm'] ?: null,
            'dureza_gh' => $d['dureza_gh'] ?: null,
            'observaciones' => $d['observaciones'] ?: null,
        ])->id_lote;
    }

    /**
     * Edita datos del lote (sin cambiar la especie). El trigger
     * trg_lote_au ajusta el stock si cambia cantidad_inicial.
     */
    public function actualizarDatos(array $d): void
    {
        $this->id_proveedor = $d['id_proveedor'];
        $this->fecha_recepcion = $d['fecha_recepcion'];
        $this->cantidad_inicial = $d['cantidad_inicial'];
        $this->precio_compra = $d['precio_compra'] ?: 0;
        $this->ph_agua = $d['ph_agua'] !== '' && $d['ph_agua'] !== null ? $d['ph_agua'] : null;
        $this->temperatura_c = $d['temperatura_c'] ?: null;
        $this->amoniaco_ppm = $d['amoniaco_ppm'] ?: null;
        $this->nitritos_ppm = $d['nitritos_ppm'] ?: null;
        $this->dureza_gh = $d['dureza_gh'] ?: null;
        $this->observaciones = $d['observaciones'] ?: null;
        $this->save();
    }

    /** Lotes activos para contadores del panel. */
    public static function contadoresPanel(): object
    {
        return DB::table('v_lotes')
            ->selectRaw("SUM(CASE WHEN estado = 'activo' AND disponibles > 0 THEN 1 ELSE 0 END) AS activos")
            ->selectRaw('SUM(en_tratamiento) AS en_tratamiento')
            ->first();
    }

    public static function tratamientos(int $loteId): array
    {
        return DB::table('tratamientos as t')
            ->join('usuarios as u', 'u.id_usuario', '=', 't.id_usuario')
            ->leftJoin('productos as p', 'p.id_producto', '=', 't.id_producto')
            ->where('t.id_lote', $loteId)
            ->orderByDesc('t.fecha_inicio')
            ->get(['t.*', 'u.nombre_completo as usuario', 'p.nombre as producto_catalogo'])
            ->all();
    }

    public static function retiros(int $loteId): array
    {
        return DB::table('retiros_lote as r')
            ->join('usuarios as u', 'u.id_usuario', '=', 'r.id_usuario')
            ->where('r.id_lote', $loteId)
            ->orderByDesc('r.fecha_retiro')
            ->get(['r.*', 'u.nombre_completo as usuario'])
            ->all();
    }
}
