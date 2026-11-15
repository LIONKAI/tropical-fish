<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Cliente extends Model
{
    protected $table = 'clientes';

    protected $primaryKey = 'id_cliente';

    public $timestamps = false;

    protected $fillable = ['codigo', 'ci_nit', 'nombre', 'telefono', 'email', 'activo'];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'fecha_registro' => 'datetime',
        ];
    }

    public static function listar(): array
    {
        return DB::table('clientes as c')
            ->select('c.*')
            ->selectRaw('(SELECT COUNT(*) FROM ventas v WHERE v.id_cliente = c.id_cliente) AS num_ventas')
            ->orderBy('c.nombre')
            ->get()
            ->all();
    }

    public static function buscar(string $q): array
    {
        return DB::table('clientes')
            ->where('activo', 1)
            ->where(function ($w) use ($q) {
                $w->where('nombre', 'like', "%{$q}%")
                    ->orWhere('telefono', 'like', "%{$q}%")
                    ->orWhere('ci_nit', 'like', "%{$q}%")
                    ->orWhere('codigo', 'like', "%{$q}%");
            })
            ->orderBy('nombre')
            ->limit(10)
            ->get(['id_cliente', 'codigo', 'ci_nit', 'nombre', 'telefono'])
            ->all();
    }

    public static function crearCliente(array $d): int
    {
        return static::create(static::atributos($d) + ['codigo' => ''])->id_cliente;
    }

    public function actualizarDatos(array $d): void
    {
        $this->fill(static::atributos($d));
        $this->save();
    }

    public function cambiarEstado(bool $activo): void
    {
        $this->activo = $activo;
        $this->save();
    }

    private static function atributos(array $d): array
    {
        return [
            'ci_nit' => $d['ci_nit'] ?: null,
            'nombre' => $d['nombre'],
            'telefono' => $d['telefono'] ?: null,
            'email' => $d['email'] ?: null,
        ];
    }
}
