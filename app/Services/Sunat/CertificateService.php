<?php

namespace App\Services\Sunat;

use App\Exceptions\BillingException;
use App\Models\Company;
use Carbon\Carbon;

/**
 * Convierte el certificado digital (.pfx / .p12 / .pem) al formato PEM que usa
 * Greenter (clave privada + certificado en un solo bloque) y lo guarda cifrado.
 */
class CertificateService
{
    public function store(Company $company, string $content, ?string $password, string $extension): array
    {
        $pem = in_array(strtolower($extension), ['pfx', 'p12'], true)
            ? $this->pfxToPem($content, (string) $password)
            : $content;

        $info = $this->inspect($pem);

        $company->forceFill([
            'certificate' => $pem,
            'certificate_expires_at' => $info['valid_to'],
        ])->save();

        return $info;
    }

    public function pfxToPem(string $pfx, string $password): string
    {
        $certs = [];

        if (! openssl_pkcs12_read($pfx, $certs, $password)) {
            $error = openssl_error_string() ?: '';
            $hint = str_contains($error, 'unsupported')
                ? ' El .pfx usa cifrado antiguo (RC2-40). Conviértelo con: openssl pkcs12 -in cert.pfx -nodes -legacy -out cert.pem y sube el .pem.'
                : ' Verifica la contraseña.';

            throw new BillingException('No se pudo leer el certificado .pfx.'.$hint, ['openssl' => $error]);
        }

        $pem = $certs['pkey'].$certs['cert'];

        foreach ($certs['extracerts'] ?? [] as $extra) {
            $pem .= $extra;
        }

        return $pem;
    }

    public function inspect(string $pem): array
    {
        $cert = openssl_x509_read($pem);
        $key = openssl_pkey_get_private($pem);

        if (! $cert || ! $key) {
            throw new BillingException('El archivo PEM debe contener la clave privada y el certificado.');
        }

        if (! openssl_x509_check_private_key($cert, $key)) {
            throw new BillingException('La clave privada no corresponde al certificado.');
        }

        $data = openssl_x509_parse($cert);

        return [
            'subject' => $data['subject']['CN'] ?? ($data['name'] ?? null),
            'issuer' => $data['issuer']['CN'] ?? null,
            'serial' => $data['serialNumberHex'] ?? null,
            'valid_from' => Carbon::createFromTimestamp($data['validFrom_time_t']),
            'valid_to' => Carbon::createFromTimestamp($data['validTo_time_t']),
        ];
    }

    /**
     * Genera un certificado autofirmado. SUNAT beta acepta cualquier certificado,
     * así que sirve para probar la integración sin comprar uno.
     */
    public function selfSigned(Company $company, int $days = 3650): string
    {
        // En Windows (Laragon, XAMPP, WAMP) PHP suele no encontrar openssl.cnf y las
        // funciones openssl_csr_* fallan. Usamos un openssl.cnf mínimo propio.
        $configFile = $this->minimalOpensslConfig();
        $options = [
            'config' => $configFile,
            'digest_alg' => 'sha256',
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];

        try {
            $key = openssl_pkey_new($options) ?: $this->opensslFail('generar la clave privada');

            $dn = [
                'countryName' => 'PE',
                'organizationName' => mb_substr($company->razon_social, 0, 60),
                'commonName' => $company->ruc,
            ];

            $csr = openssl_csr_new($dn, $key, $options) ?: $this->opensslFail('crear la solicitud de certificado');
            $x509 = openssl_csr_sign($csr, null, $key, $days, $options) ?: $this->opensslFail('firmar el certificado');

            openssl_pkey_export($key, $privatePem, null, $options) || $this->opensslFail('exportar la clave privada');
            openssl_x509_export($x509, $certPem) || $this->opensslFail('exportar el certificado');
        } finally {
            @unlink($configFile);
        }

        return $privatePem.$certPem;
    }

    private function minimalOpensslConfig(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'ossl').'.cnf';

        file_put_contents($path, implode(PHP_EOL, [
            'HOME = .',
            '[ req ]',
            'distinguished_name = req_distinguished_name',
            'x509_extensions = v3_ca',
            'prompt = no',
            '[ req_distinguished_name ]',
            '[ v3_ca ]',
            'basicConstraints = CA:FALSE',
            'keyUsage = digitalSignature, nonRepudiation, keyEncipherment',
            '',
        ]));

        return $path;
    }

    private function opensslFail(string $step): never
    {
        $errors = [];
        while ($e = openssl_error_string()) {
            $errors[] = $e;
        }

        throw new BillingException("OpenSSL no pudo {$step}.", ['openssl' => $errors]);
    }
}
