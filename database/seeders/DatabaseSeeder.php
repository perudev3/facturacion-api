<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Crea un usuario y una empresa demo lista para emitir en el entorno BETA de SUNAT.
 * Después ejecuta: php artisan sunat:demo-certificate
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => env('DEMO_USER_EMAIL', 'admin@demo.pe')],
            ['name' => 'Administrador', 'password' => env('DEMO_USER_PASSWORD', 'password')],
        );

        $company = Company::where('ruc', env('DEMO_RUC', '20000000001'))->first();

        if (! $company) {
            $company = new Company([
                'ruc' => env('DEMO_RUC', '20000000001'),
                'razon_social' => env('DEMO_RAZON_SOCIAL', 'EMPRESA DEMO S.A.C.'),
                'nombre_comercial' => 'DEMO',
                'ubigeo' => '200101',
                'departamento' => 'PIURA',
                'provincia' => 'PIURA',
                'distrito' => 'PIURA',
                'urbanizacion' => '-',
                'direccion' => 'AV. GRAU 123',
                'telefono' => '073-000000',
                'email' => 'facturacion@demo.pe',
                'environment' => 'beta',
                'active' => true,
            ]);
            $company->user()->associate($user);
            $company->save();
        }

        $branch = $company->branches()->firstOrCreate(['code' => '0000'], [
            'name' => 'PRINCIPAL',
            'ubigeo' => $company->ubigeo,
            'departamento' => $company->departamento,
            'provincia' => $company->provincia,
            'distrito' => $company->distrito,
            'urbanizacion' => $company->urbanizacion,
            'direccion' => $company->direccion,
        ]);

        $series = [
            ['01', 'F001'], ['03', 'B001'],
            ['07', 'FC01'], ['07', 'BC01'],
            ['08', 'FD01'], ['08', 'BD01'],
            ['09', 'T001'],
        ];

        foreach ($series as [$type, $serie]) {
            $company->series()->firstOrCreate(
                ['document_type' => $type, 'serie' => $serie],
                ['branch_id' => $branch->id, 'correlativo' => 0, 'active' => true],
            );
        }

        $token = $company->createToken('demo', ['billing'])->plainTextToken;

        $this->command?->info('Usuario panel: '.$user->email.' / '.env('DEMO_USER_PASSWORD', 'password'));
        $this->command?->info('Empresa demo: '.$company->ruc.' (beta)');
        $this->command?->warn('Token de empresa (guárdalo): '.$token);
    }
}
