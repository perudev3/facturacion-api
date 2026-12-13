<?php

namespace App\Console\Commands;

use App\Models\Company;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CertificatesExpiring extends Command
{
    protected $signature = 'sunat:certificates-expiring {--days=30}';

    protected $description = 'Lista las empresas cuyo certificado digital vence pronto';

    public function handle(): int
    {
        $companies = Company::query()
            ->where('active', true)
            ->whereNotNull('certificate_expires_at')
            ->where('certificate_expires_at', '<=', now()->addDays((int) $this->option('days')))
            ->get();

        foreach ($companies as $company) {
            $msg = "Certificado de {$company->ruc} {$company->razon_social} vence el {$company->certificate_expires_at->format('d/m/Y')}";
            Log::warning($msg);
            $this->warn($msg);
        }

        if ($companies->isEmpty()) {
            $this->info('Ningún certificado vence en los próximos '.$this->option('days').' días.');
        }

        return self::SUCCESS;
    }
}
