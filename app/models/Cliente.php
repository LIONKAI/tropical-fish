<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Cliente extends Model
{
    protected $table = 'clientes';

    public $timestamps = false;

    protected $fillable = ['nombre', 'telefono'];

    protected function casts(): array
    {
        return ['creado_en' => 'datetime'];
    }

    public static function listar(): array
    {
        return DB::table('clientes as c')
            ->select('c.*')
            ->selectRaw('(SELECT COUNT(*) FROM ventas v WHERE v.cliente_id = c.id) AS num_ventas')
            ->orderBy('c.nombre')
            ->get()
            ->all();
    }

    public static function buscar(string $q): array
    {
        return DB::table('clientes')
            ->where('nombre', 'like', "%{$q}%")
            ->orWhere('telefono', 'like', "%{$q}%")
            ->orderBy('nombre')
            ->limit(10)
            ->get(['id', 'nombre', 'telefono'])
            ->all();
    }

    public static function crearCliente(string $nombre, ?string $telefono = null): int
    {
        return static::create(['nombre' => $nombre, 'telefono' => $telefono])->id;
    }
}
