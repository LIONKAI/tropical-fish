<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class Categoria extends Model
{
    protected $table = 'categorias';

    protected $primaryKey = 'id_categoria';

    public $timestamps = false;

    protected $fillable = ['codigo', 'nombre', 'descripcion', 'maneja_lotes', 'activo'];

    protected function casts(): array
    {
        return [
            'maneja_lotes' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    public static function listar(bool $soloActivas = false): Collection
    {
        $q = static::orderBy('nombre');
        if ($soloActivas) {
            $q->where('activo', 1);
        }

        return $q->get();
    }

    public static function crearCategoria(string $nombre, bool $manejaLotes, ?string $descripcion = null): self
    {
        return static::create([
            'codigo' => '',
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'maneja_lotes' => $manejaLotes,
        ]);
    }

    public function cambiarEstado(bool $activo): void
    {
        $this->activo = $activo;
        $this->save();
    }
}
