<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Services\Sunat\CertificateService;
use Illuminate\Http\Request;

class CertificateController extends Controller
{
    public function __construct(private readonly CertificateService $certificates) {}

    /**
     * Sube el certificado digital (.pfx/.p12 con contraseña, o .pem con clave privada).
     * Se guarda cifrado en base de datos; el archivo original no se conserva.
     */
    public function store(Request $request, Company $company)
    {
        CompanyController::authorizeCompany($request, $company);

        $request->validate([
            'certificate' => ['required', 'file', 'max:100'],
            'password' => ['nullable', 'string'],
        ]);

        $file = $request->file('certificate');
        $extension = strtolower($file->getClientOriginalExtension());

        abort_unless(in_array($extension, ['pfx', 'p12', 'pem'], true), 422, 'El certificado debe ser .pfx, .p12 o .pem');

        $info = $this->certificates->store($company, $file->get(), $request->input('password'), $extension);

        return $this->ok([
            'titular' => $info['subject'],
            'emisor' => $info['issuer'],
            'serie' => $info['serial'],
            'valido_desde' => $info['valid_from']->toDateString(),
            'valido_hasta' => $info['valid_to']->toDateString(),
        ], 'Certificado cargado correctamente.');
    }

    public function destroy(Request $request, Company $company)
    {
        CompanyController::authorizeCompany($request, $company);

        $company->forceFill(['certificate' => null, 'certificate_expires_at' => null])->save();

        return $this->ok(null, 'Certificado eliminado.');
    }
}
