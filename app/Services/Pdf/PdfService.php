<?php

namespace App\Services\Pdf;

use App\Models\Despatch;
use App\Models\Document;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\Storage;

/**
 * Representación impresa (PDF) en formato A4 o ticket de 80 mm, con QR y hash
 * según lo exigido por SUNAT.
 */
class PdfService
{
    public function document(Document $document, string $format = 'a4'): string
    {
        $document->loadMissing(['company', 'branch', 'items']);

        $data = [
            'doc' => $document,
            'company' => $document->company,
            'branch' => $document->branch,
            'logo' => $this->logo($document->company->logo_path),
            'qr' => $this->qr(implode('|', [
                $document->company->ruc,
                $document->document_type->value,
                $document->serie,
                $document->correlativo,
                number_format($document->igv, 2, '.', ''),
                number_format($document->total, 2, '.', ''),
                $document->issue_date->format('Y-m-d'),
                $document->client_doc_type,
                $document->client_doc_number,
                $document->hash,
            ]).'|'),
            'identity' => config('sunat.catalogs.identity_document_types'),
            'symbol' => ['PEN' => 'S/', 'USD' => 'US$', 'EUR' => '€'][$document->currency] ?? $document->currency,
        ];

        if ($format === 'ticket') {
            // 80 mm de ancho (226.77 pt); alto estimado según el número de ítems
            $height = 520 + $document->items->count() * 28 + ($document->installments ? 60 : 0);

            return Pdf::loadView('pdf.ticket', $data)->setPaper([0, 0, 226.77, $height])->output();
        }

        return Pdf::loadView('pdf.a4', $data)->setPaper('a4')->output();
    }

    public function despatch(Despatch $despatch): string
    {
        $despatch->loadMissing(['company', 'branch', 'items']);

        return Pdf::loadView('pdf.despatch', [
            'doc' => $despatch,
            'company' => $despatch->company,
            'logo' => $this->logo($despatch->company->logo_path),
            'qr' => $this->qr(implode('|', [
                $despatch->company->ruc, '09', $despatch->serie, $despatch->correlativo,
                $despatch->issue_date->format('Y-m-d'), $despatch->hash,
            ]).'|'),
            'reasons' => config('sunat.catalogs.transfer_reasons'),
            'modes' => config('sunat.catalogs.transport_modes'),
        ])->setPaper('a4')->output();
    }

    private function qr(string $text): string
    {
        $options = new QROptions([
            'outputType' => QROutputInterface::GDIMAGE_PNG,
            'scale' => 4,
            'outputBase64' => true,
            'imageTransparent' => false,
        ]);

        return (new QRCode($options))->render($text);
    }

    private function logo(?string $path): ?string
    {
        if (! $path || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        $mime = Storage::disk('local')->mimeType($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode(Storage::disk('local')->get($path));
    }
}
