<?php

namespace App\Services\Sunat\Builders;

use App\Models\Branch;
use App\Models\Company;
use Greenter\Model\Company\Address;
use Greenter\Model\Company\Company as GreenterCompany;

class CompanyBuilder
{
    /**
     * El emisor usa la dirección y el código del establecimiento anexo desde donde se
     * emite el comprobante (cbc:AddressTypeCode). 0000 = domicilio fiscal.
     */
    public static function build(Company $company, ?Branch $branch = null): GreenterCompany
    {
        $source = $branch ?? $company;

        $address = (new Address())
            ->setUbigueo($source->ubigeo)
            ->setCodigoPais('PE')
            ->setDepartamento($source->departamento)
            ->setProvincia($source->provincia)
            ->setDistrito($source->distrito)
            ->setUrbanizacion($source->urbanizacion ?: '-')
            ->setDireccion($source->direccion)
            ->setCodLocal($branch?->code ?? '0000');

        return (new GreenterCompany())
            ->setRuc($company->ruc)
            ->setRazonSocial($company->razon_social)
            ->setNombreComercial($company->nombre_comercial ?: $company->razon_social)
            ->setAddress($address);
    }
}
