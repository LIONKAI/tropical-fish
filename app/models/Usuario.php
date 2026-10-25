<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;

/**
 * Usuario del sistema (tabla `usuarios`).
 * La contraseña vive en `clave_hash`; el identificador de login es `usuario`.
 */
class Usuario extends Authenticatable
{
    protected $table = 'usuarios';

    public $timestamps = false;

    protected $fillable = [
        'nombre', 'usuario', 'clave_hash', 'rol', 'activo',
    ];

    protected $hidden = [
        'clave_hash',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'ultimo_acceso' => 'datetime',
            'creado_en' => 'datetime',
        ];
    }

    /** Columna de contraseña para el guard de Laravel (`clave_hash`). */
    public function getAuthPasswordName(): string
    {
        return 'clave_hash';
    }

    public function esAdmin(): bool
    {
        return $this->rol === 'administrador';
    }

    public static function buscarPorUsuario(string $usuario): ?self
    {
        return static::where('usuario', $usuario)->first();
    }

    public static function listar(): Collection
    {
        return static::orderBy('nombre')->get([
            'id', 'nombre', 'usuario', 'rol', 'activo', 'ultimo_acceso', 'creado_en',
        ]);
    }

    public static function crearUsuario(array $d): self
    {
        return static::create([
            'nombre' => $d['nombre'],
            'usuario' => $d['usuario'],
            'clave_hash' => password_hash($d['clave'], PASSWORD_BCRYPT),
            'rol' => $d['rol'],
        ]);
    }

    public function actualizarDatos(array $d): void
    {
        $this->nombre = $d['nombre'];
        $this->usuario = $d['usuario'];
        $this->rol = $d['rol'];
        if (! empty($d['clave'])) {
            $this->clave_hash = password_hash($d['clave'], PASSWORD_BCRYPT);
        }
        $this->save();
    }

    public function cambiarEstado(bool $activo): void
    {
        $this->activo = $activo;
        $this->save();
        if (! $activo) {
            DB::table('sesiones')->where('usuario_id', $this->id)->delete();
        }
    }

    public function marcarAcceso(): void
    {
        DB::table('usuarios')->where('id', $this->id)->update(['ultimo_acceso' => now()]);
    }

    /** Sesiones activas registradas en la base de datos (RNF-08). */
    public static function sesionesActivas(): array
    {
        return DB::table('sesiones as s')
            ->join('usuarios as u', 'u.id', '=', 's.usuario_id')
            ->orderByDesc('s.ultima_actividad')
            ->get(['s.id', 's.ip', 's.ultima_actividad', 's.creado_en', 'u.nombre', 'u.usuario'])
            ->all();
    }
}
