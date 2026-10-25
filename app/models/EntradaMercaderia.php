<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EntradaMercaderia extends Model
{
    protected $table = 'entradas_mercaderia';

    public $timestamps = false;

    protected $fillable = ['proveedor_id', 'usuario_id', 'nro_documento', 'observacion', 'total'];

    public static function listar(): array
    {
        return DB::table('entradas_mercaderia as e')
            ->join('proveedores as pr', 'pr.id', '=', 'e.proveedor_id')
            ->join('usuarios as u', 'u.id', '=', 'e.usuario_id')
            ->select('e.*', 'pr.nombre as proveedor', 'u.nombre as usuario')
            ->selectRaw('(SELECT COUNT(*) FROM detalle_entradas d WHERE d.entrada_id = e.id) AS lineas')
            ->orderByDesc('e.fecha')
            ->get()
            ->all();
    }

    public static function obtenerCompleta(int $id): ?object
    {
        return DB::table('entradas_mercaderia as e')
            ->join('proveedores as pr', 'pr.id', '=', 'e.proveedor_id')
            ->join('usuarios as u', 'u.id', '=', 'e.usuario_id')
            ->where('e.id', $id)
            ->first(['e.*', 'pr.nombre as proveedor', 'u.nombre as usuario']);
    }

    public static function detalle(int $id): array
    {
        return DB::table('detalle_entradas as d')
            ->join('productos as p', 'p.id', '=', 'd.producto_id')
            ->where('d.entrada_id', $id)
            ->get(['d.*', 'p.codigo', 'p.nombre', 'p.unidad'])
            ->all();
    }

    /**
     * Registra la entrada con su detalle en una transacción.
     * Los triggers trg_dent_* actualizan stock y total.
     */
    public static function registrar(array $cabecera, array $lineas): int
    {
        return DB::transaction(function () use ($cabecera, $lineas) {
            $entradaId = DB::table('entradas_mercaderia')->insertGetId([
                'proveedor_id' => $cabecera['proveedor_id'],
                'usuario_id' => $cabecera['usuario_id'],
                'nro_documento' => $cabecera['nro_documento'] ?: null,
                'observacion' => $cabecera['observacion'] ?: null,
            ]);

            foreach ($lineas as $l) {
                DB::table('detalle_entradas')->insert([
                    'entrada_id' => $entradaId,
                    'producto_id' => $l['producto_id'],
                    'cantidad' => $l['cantidad'],
                    'precio_compra' => $l['precio_compra'],
                    'subtotal' => $l['cantidad'] * $l['precio_compra'],
                ]);
            }

            return $entradaId;
        });
    }
}
