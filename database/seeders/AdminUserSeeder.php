<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Crea o actualiza el administrador inicial del panel.
 *
 * Ejecutar: php artisan db:seed --class=AdminUserSeeder --force
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'peru.dev3@gmail.com'],
            [
                'name' => 'Administrador',
                // Hash bcrypt de la contraseña inicial solicitada.
                'password' => '$2y$12$ROSvZsd3MgOiRdkEOyJsPu83WT5P3i8ed9a3UYlY96ZRxPlqCaN5.',
            ]
        );

        $this->command?->info('Usuario administrador creado/actualizado: peru.dev3@gmail.com');
    }
}
