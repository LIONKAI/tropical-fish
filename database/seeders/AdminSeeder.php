<?php

namespace Database\Seeders;

use App\Models\Usuario;
use Illuminate\Database\Seeder;

/**
 * Cuenta de administrador adicional. Se puede ejecutar sola, sin borrar datos:
 *   php artisan db:seed --class=AdminSeeder
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        Usuario::firstOrCreate(
            ['usuario' => 'propietaria'],
            [
                'codigo' => Usuario::proximoCodigo(),
                'ci' => '9876543',
                'nombre' => 'Propietaria Tropical Fish',
                'password' => 'Tropical2026',
                'rol' => 'administrador',
                'estado' => 'activo',
            ]
        );
    }
}
