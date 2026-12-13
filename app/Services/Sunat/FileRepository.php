<?php

namespace App\Services\Sunat;

use App\Models\Company;
use Illuminate\Support\Facades\Storage;

/**
 * Guarda XML firmados y CDR en storage/app/private/sunat/{ruc}/{xml|cdr}/.
 * SUNAT exige conservarlos (y ponerlos a disposición del adquiriente).
 */
class FileRepository
{
    public function putXml(Company $company, string $name, string $xml): string
    {
        $path = $this->base($company)."/xml/{$name}.xml";
        Storage::disk('local')->put($path, $xml);

        return $path;
    }

    public function putCdr(Company $company, string $name, string $zip): string
    {
        $path = $this->base($company)."/cdr/R-{$name}.zip";
        Storage::disk('local')->put($path, $zip);

        return $path;
    }

    public function get(?string $path): ?string
    {
        if (! $path || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        return Storage::disk('local')->get($path);
    }

    private function base(Company $company): string
    {
        return config('sunat.storage_path', 'sunat').'/'.$company->ruc;
    }
}
