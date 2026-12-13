<?php

namespace App\Services\Sunat;

use App\Exceptions\BillingException;
use App\Models\Company;
use Greenter\Api;
use Greenter\See;
use Greenter\Ws\Services\SunatEndpoints;

/**
 * Crea instancias de Greenter configuradas para una empresa concreta
 * (certificado digital, clave SOL y endpoints según el entorno).
 */
class GreenterFactory
{
    /** Cliente SOAP para facturas, boletas, notas, resúmenes y bajas. */
    public function see(Company $company): See
    {
        $this->ensureReady($company);

        $see = new See();
        $see->setCertificate($company->certificate);
        $see->setService($company->isProduction() ? SunatEndpoints::FE_PRODUCCION : SunatEndpoints::FE_BETA);
        $see->setClaveSOL($company->ruc, $company->solUser(), $company->solPass());
        $see->setCachePath(storage_path('framework/cache/greenter'));

        return $see;
    }

    /** Cliente REST para la Guía de Remisión Electrónica (GRE 2022). */
    public function api(Company $company): Api
    {
        $this->ensureReady($company);

        $env = $company->isProduction() ? 'production' : 'beta';
        $endpoints = config("sunat.gre.{$env}");

        if ($company->isProduction()) {
            if (! $company->gre_client_id || ! $company->gre_client_secret) {
                throw new BillingException('La empresa no tiene configuradas las credenciales API (client_id / client_secret) para guías de remisión. Genéralas en SUNAT Operaciones en Línea.');
            }
            $clientId = $company->gre_client_id;
            $clientSecret = $company->gre_client_secret;
        } else {
            $clientId = $endpoints['client_id'];
            $clientSecret = $endpoints['client_secret'];
        }

        $api = new Api([
            'auth' => $endpoints['auth'],
            'cpe' => $endpoints['cpe'],
        ]);

        return $api->setBuilderOptions([
            'strict_variables' => true,
            'optimizations' => 0,
            'debug' => true,
            'cache' => false,
        ])
            ->setApiCredentials($clientId, $clientSecret)
            ->setClaveSOL($company->ruc, $company->solUser(), $company->solPass())
            ->setCertificate($company->certificate);
    }

    /** Servicio de consulta de CDR (solo producción, requiere clave SOL real). */
    public function consultService(Company $company): \Greenter\Ws\Services\ConsultCdrService
    {
        if (! $company->isProduction()) {
            throw new BillingException('La consulta de CDR solo está disponible en el entorno de producción de SUNAT.');
        }

        $ws = new \Greenter\Ws\Services\SoapClient(SunatEndpoints::FE_CONSULTA_CDR.'?wsdl');
        $ws->setCredentials($company->ruc.$company->solUser(), $company->solPass());

        $service = new \Greenter\Ws\Services\ConsultCdrService();
        $service->setClient($ws);

        return $service;
    }

    private function ensureReady(Company $company): void
    {
        if (! $company->active) {
            throw new BillingException('La empresa está desactivada.', [], 403);
        }

        if (! $company->hasCertificate()) {
            throw new BillingException('La empresa no tiene un certificado digital cargado. Súbelo en POST /api/companies/{id}/certificate.');
        }

        if ($company->certificate_expires_at && $company->certificate_expires_at->isPast()) {
            throw new BillingException('El certificado digital de la empresa venció el '.$company->certificate_expires_at->format('d/m/Y').'.');
        }

        if ($company->isProduction() && (! $company->sol_user || ! $company->sol_pass)) {
            throw new BillingException('La empresa está en producción pero no tiene usuario y clave SOL secundarios configurados.');
        }

        @mkdir(storage_path('framework/cache/greenter'), 0775, true);
        ini_set('default_socket_timeout', (string) config('sunat.timeout', 60));
    }
}
