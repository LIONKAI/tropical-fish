<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class Categoria extends Model
{
    protected $table = 'categorias';

    public $timestamps = false;

    protected $fillable = ['nombre', 'maneja_lotes', 'activo'];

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

    public static function crearCategoria(string $nombre, bool $manejaLotes): self
    {
        return static::create([
            'nombre' => $nombre,
            'maneja_lotes' => $manejaLotes,
        ]);
    }

    public function cambiarEstado(bool $activo): void
    {
        $this->activo = $activo;
        $this->save();
    }
}
