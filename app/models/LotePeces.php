<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class LotePeces extends Model
{
    protected $table = 'lotes_peces';

    public $timestamps = false;

    protected $fillable = [
        'codigo_lote', 'producto_id', 'proveedor_id', 'usuario_id',
        'fecha_recepcion', 'cantidad_inicial', 'precio_compra',
        'ph', 'temperatura', 'amoniaco', 'nitritos', 'dureza', 'observaciones',
    ];

    public static function listar(): array
    {
        return DB::table('lotes_peces as l')
            ->join('productos as p', 'p.id', '=', 'l.producto_id')
            ->join('proveedores as pr', 'pr.id', '=', 'l.proveedor_id')
            ->select('l.*', 'p.nombre as producto', 'pr.nombre as proveedor')
            ->selectRaw('(l.cantidad_inicial - l.total_retirado) AS disponibles')
            ->orderByDesc('l.fecha_recepcion')
            ->orderByDesc('l.id')
            ->get()
            ->all();
    }

    public static function obtenerCompleto(int $id): ?object
    {
        return DB::table('lotes_peces as l')
            ->join('productos as p', 'p.id', '=', 'l.producto_id')
            ->join('proveedores as pr', 'pr.id', '=', 'l.proveedor_id')
            ->join('usuarios as u', 'u.id', '=', 'l.usuario_id')
            ->select('l.*', 'p.nombre as producto', 'p.codigo as producto_codigo',
                'pr.nombre as proveedor', 'u.nombre as usuario')
            ->selectRaw('(l.cantidad_inicial - l.total_retirado) AS disponibles')
            ->where('l.id', $id)
            ->first();
    }

    /** Genera el código de lote: LOT-AAAA-NNN correlativo por año. */
    public static function siguienteCodigo(): string
    {
        $anio = date('Y');
        $n = static::where('codigo_lote', 'like', "LOT-$anio-%")->count();

        return sprintf('LOT-%s-%03d', $anio, $n + 1);
    }

    /** Crea el lote; el trigger trg_lote_ai suma el stock. */
    public static function registrar(array $d): int
    {
        return static::create([
            'codigo_lote' => static::siguienteCodigo(),
            'producto_id' => $d['producto_id'],
            'proveedor_id' => $d['proveedor_id'],
            'usuario_id' => $d['usuario_id'],
            'fecha_recepcion' => $d['fecha_recepcion'],
            'cantidad_inicial' => $d['cantidad_inicial'],
            'precio_compra' => $d['precio_compra'] ?: null,
            'ph' => $d['ph'] !== '' && $d['ph'] !== null ? $d['ph'] : null,
            'temperatura' => $d['temperatura'] ?: null,
            'amoniaco' => $d['amoniaco'] ?: null,
            'nitritos' => $d['nitritos'] ?: null,
            'dureza' => $d['dureza'] ?: null,
            'observaciones' => $d['observaciones'] ?: null,
        ])->id;
    }

    public static function tratamientos(int $loteId): array
    {
        return DB::table('tratamientos as t')
            ->join('usuarios as u', 'u.id', '=', 't.usuario_id')
            ->where('t.lote_id', $loteId)
            ->orderByDesc('t.fecha_inicio')
            ->get(['t.*', 'u.nombre as usuario'])
            ->all();
    }

    public static function retiros(int $loteId): array
    {
        return DB::table('retiros_lote as r')
            ->join('usuarios as u', 'u.id', '=', 'r.usuario_id')
            ->where('r.lote_id', $loteId)
            ->orderByDesc('r.fecha')
            ->get(['r.*', 'u.nombre as usuario'])
            ->all();
    }
}
