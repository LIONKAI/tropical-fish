<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EntradaMercaderia extends Model
{
    protected $table = 'entradas_mercaderia';

    protected $primaryKey = 'id_entrada';

    public $timestamps = false;

    protected $fillable = [
        'codigo', 'id_proveedor', 'id_usuario', 'fecha_entrada', 'nro_documento',
        'total', 'observaciones', 'estado', 'motivo_anulacion', 'id_usuario_anula',
    ];

    public static function listar(array $filtros = []): array
    {
        $q = DB::table('entradas_mercaderia as e')
            ->join('proveedores as pr', 'pr.id_proveedor', '=', 'e.id_proveedor')
            ->join('usuarios as u', 'u.id_usuario', '=', 'e.id_usuario')
            ->select('e.*', 'pr.nombre as proveedor', 'pr.codigo as codigo_proveedor',
                'u.nombre_completo as usuario', 'u.codigo as codigo_usuario')
            ->selectRaw('(SELECT COUNT(*) FROM detalle_entradas d WHERE d.id_entrada = e.id_entrada) AS items')
            ->orderByDesc('e.fecha_entrada');
        if (! empty($filtros['desde'])) {
            $q->whereDate('e.fecha_entrada', '>=', $filtros['desde']);
        }
        if (! empty($filtros['hasta'])) {
            $q->whereDate('e.fecha_entrada', '<=', $filtros['hasta']);
        }
        if (! empty($filtros['proveedor'])) {
            $q->where('e.id_proveedor', $filtros['proveedor']);
        }
        if (! empty($filtros['estado'])) {
            $q->where('e.estado', $filtros['estado']);
        }

        return $q->get()->all();
    }

    public static function obtenerCompleta(int $id): ?object
    {
        return DB::table('entradas_mercaderia as e')
            ->join('proveedores as pr', 'pr.id_proveedor', '=', 'e.id_proveedor')
            ->join('usuarios as u', 'u.id_usuario', '=', 'e.id_usuario')
            ->where('e.id_entrada', $id)
            ->first(['e.*', 'pr.nombre as proveedor', 'pr.codigo as codigo_proveedor',
                'u.nombre_completo as usuario']);
    }

    public static function detalle(int $id): array
    {
        return DB::table('detalle_entradas as d')
            ->join('productos as p', 'p.id_producto', '=', 'd.id_producto')
            ->where('d.id_entrada', $id)
            ->get(['d.*', 'p.codigo', 'p.nombre', 'p.unidad'])
            ->all();
    }

    /**
     * Registra la entrada con su detalle en una transacción.
     * Los triggers trg_dent_* suman stock, precio de compra y total.
     */
    public static function registrar(array $cabecera, array $lineas): int
    {
        return DB::transaction(function () use ($cabecera, $lineas) {
            $entradaId = DB::table('entradas_mercaderia')->insertGetId([
                'codigo' => '',
                'id_proveedor' => $cabecera['id_proveedor'],
                'id_usuario' => $cabecera['id_usuario'],
                'nro_documento' => $cabecera['nro_documento'] ?: null,
                'observaciones' => $cabecera['observaciones'] ?: null,
            ]);

            foreach ($lineas as $l) {
                DB::table('detalle_entradas')->insert([
                    'id_entrada' => $entradaId,
                    'id_producto' => $l['id_producto'],
                    'cantidad' => $l['cantidad'],
                    'precio_compra' => $l['precio_compra'],
                ]);
            }

            return $entradaId;
        });
    }

    /**
     * Anula la entrada (no se borra): el trigger revierte el stock
     * y valida que aún haya unidades disponibles para devolver.
     */
    public static function anular(int $id, string $motivo, int $usuarioAnula): void
    {
        DB::table('entradas_mercaderia')->where('id_entrada', $id)->update([
            'estado' => 'anulada',
            'motivo_anulacion' => $motivo,
            'id_usuario_anula' => $usuarioAnula,
        ]);
    }
}
