<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Services\Sunat\CertificateService;
use Illuminate\Console\Command;

class GenerateDemoCertificate extends Command
{
    protected $signature = 'sunat:demo-certificate {ruc? : RUC de la empresa (por defecto la demo)}';

    protected $description = 'Genera un certificado autofirmado para probar en el entorno BETA de SUNAT';

    public function handle(CertificateService $certificates): int
    {
        $ruc = $this->argument('ruc') ?: env('DEMO_RUC', '20000000001');
        $company = Company::where('ruc', $ruc)->first();

        if (! $company) {
            $this->error("No existe la empresa con RUC {$ruc}. Ejecuta primero: php artisan db:seed");

            return self::FAILURE;
        }

        if ($company->isProduction()) {
            $this->error('La empresa está en producción. Usa un certificado digital real emitido por una entidad acreditada.');

            return self::FAILURE;
        }

        $pem = $certificates->selfSigned($company);
        $info = $certificates->store($company, $pem, null, 'pem');

        $this->info("Certificado de prueba cargado para {$company->ruc}. Válido hasta {$info['valid_to']->toDateString()}.");

        return self::SUCCESS;
    }
}
