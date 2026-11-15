<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;

/**
 * Usuario del sistema (tabla `usuarios`, esquema v3).
 * La contraseña vive en `password_hash`; el identificador de login es `usuario`.
 * `intentos_fallidos` y `bloqueado_hasta` implementan el bloqueo temporal
 * tras varios intentos fallidos (CDU-01).
 */
class Usuario extends Authenticatable
{
    protected $table = 'usuarios';

    protected $primaryKey = 'id_usuario';

    public $timestamps = false;

    protected $fillable = [
        'codigo', 'ci', 'nombre_completo', 'telefono', 'usuario',
        'password_hash', 'rol', 'activo',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'ultimo_acceso' => 'datetime',
            'bloqueado_hasta' => 'datetime',
            'fecha_creacion' => 'datetime',
        ];
    }

    /** Columna de contraseña para el guard de Laravel (`password_hash`). */
    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function esAdmin(): bool
    {
        return $this->rol === 'administrador';
    }

    public function estaBloqueado(): bool
    {
        return $this->bloqueado_hasta !== null && $this->bloqueado_hasta->isFuture();
    }

    /** Registra un intento fallido; al llegar al máximo bloquea la cuenta. */
    public function registrarFallo(int $maxIntentos, int $bloqueoMinutos): void
    {
        $intentos = $this->intentos_fallidos + 1;
        $this->intentos_fallidos = $intentos;
        if ($intentos >= $maxIntentos) {
            $this->bloqueado_hasta = now()->addMinutes($bloqueoMinutos);
            $this->intentos_fallidos = 0;
        }
        $this->save();
    }

    public function registrarAcceso(): void
    {
        $this->intentos_fallidos = 0;
        $this->bloqueado_hasta = null;
        $this->ultimo_acceso = now();
        $this->save();
    }

    public static function buscarPorUsuario(string $usuario): ?self
    {
        return static::where('usuario', $usuario)->first();
    }

    public static function listar(): Collection
    {
        return static::orderBy('nombre_completo')->get([
            'id_usuario', 'codigo', 'ci', 'nombre_completo', 'telefono',
            'usuario', 'rol', 'activo', 'ultimo_acceso', 'fecha_creacion',
        ]);
    }

    public static function crearUsuario(array $d): self
    {
        return static::create([
            'codigo' => '',
            'ci' => $d['ci'] ?: null,
            'nombre_completo' => $d['nombre_completo'],
            'telefono' => $d['telefono'] ?: null,
            'usuario' => $d['usuario'],
            'password_hash' => password_hash($d['clave'], PASSWORD_BCRYPT),
            'rol' => $d['rol'],
        ]);
    }

    public function actualizarDatos(array $d): void
    {
        $this->ci = $d['ci'] ?: null;
        $this->nombre_completo = $d['nombre_completo'];
        $this->telefono = $d['telefono'] ?: null;
        $this->usuario = $d['usuario'];
        $this->rol = $d['rol'];
        if (! empty($d['clave'])) {
            $this->password_hash = password_hash($d['clave'], PASSWORD_BCRYPT);
        }
        $this->save();
    }

    /** Restablece la clave con una contraseña temporal generada. */
    public function restablecerClave(): string
    {
        $temporal = 'Tf'.random_int(1000, 9999).'!';
        $this->password_hash = password_hash($temporal, PASSWORD_BCRYPT);
        $this->intentos_fallidos = 0;
        $this->bloqueado_hasta = null;
        $this->save();

        return $temporal;
    }

    public function cambiarEstado(bool $activo): void
    {
        $this->activo = $activo;
        $this->save();
        if (! $activo) {
            DB::table('sesiones')
                ->where('id_usuario', $this->id_usuario)
                ->where('activa', 1)
                ->update(['activa' => 0, 'fin' => now()]);
        }
    }

    /** Elimina al usuario; falla por FK si tiene ventas, entradas o sesiones. */
    public function eliminar(): void
    {
        $this->delete();
    }

    /** true si $excluirId es el único administrador activo restante. */
    public static function ultimoAdminActivo(int $excluirId): bool
    {
        return static::where('rol', 'administrador')
            ->where('activo', 1)
            ->where('id_usuario', '!=', $excluirId)
            ->doesntExist();
    }

    /** Sesiones activas registradas en la base de datos (RNF-08). */
    public static function sesionesActivas(): array
    {
        return DB::table('sesiones as s')
            ->join('usuarios as u', 'u.id_usuario', '=', 's.id_usuario')
            ->where('s.activa', 1)
            ->orderByDesc('s.ultima_actividad')
            ->get(['s.id_sesion', 's.ip', 's.user_agent', 's.inicio', 's.ultima_actividad',
                'u.nombre_completo', 'u.usuario', 'u.codigo as codigo_usuario'])
            ->all();
    }
}
