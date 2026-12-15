<?php

namespace Database\\Seeders;

use App\\Models\\User;
use Illuminate\\Database\\Seeder;
use RuntimeException;

/**
 * Crea o actualiza el usuario administrador del panel.
 *
 * Configura ADMIN_SEED_EMAIL y ADMIN_SEED_PASSWORD en el .env del servidor
 * antes de ejecutar: php artisan db:seed --class=AdminUserSeeder --force
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = trim((string) env('ADMIN_SEED_EMAIL'));
        $password = (string) env('ADMIN_SEED_PASSWORD');

        if ($email === '' || $password === '') {
            throw new RuntimeException(
                'Configura ADMIN_SEED_EMAIL y ADMIN_SEED_PASSWORD en el archivo .env antes de ejecutar este seeder.'
            );
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('ADMIN_SEED_EMAIL no contiene un correo válido.');
        }

        if (strlen($password) < 8) {
            throw new RuntimeException('ADMIN_SEED_PASSWORD debe tener al menos 8 caracteres.');
        }

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Administrador',
                'password' => $password,
            ]
        );

        $this->command?->info('Usuario administrador creado/actualizado correctamente.');
        $this->command?->info('Correo: '.$user->email);
        $this->command?->warn('Inicia sesión mediante POST /api/auth/login para generar tu token de panel.');
    }
}
