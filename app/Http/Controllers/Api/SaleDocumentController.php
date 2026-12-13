<?php

namespace App\Http\Controllers\Api;

use App\Enums\DocumentType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\StoreNoteRequest;
use App\Http\Resources\DocumentResource;
use App\Services\Billing\DocumentService;

/**
 * Emisión de comprobantes de pago. Un endpoint por tipo para que las
 * validaciones y la documentación sean explícitas para quien integra.
 */
class SaleDocumentController extends Controller
{
    public function __construct(private readonly DocumentService $documents) {}

    /** POST /api/v1/invoices — Factura electrónica (01) */
    public function invoice(StoreInvoiceRequest $request)
    {
        return $this->issued($this->documents->issue($request->user(), DocumentType::FACTURA, $request->validated()));
    }

    /** POST /api/v1/receipts — Boleta de venta electrónica (03) */
    public function receipt(StoreInvoiceRequest $request)
    {
        $data = $request->validated();
        unset($data['detraccion']);
        $data['forma_pago'] = ['tipo' => 'Contado'];

        return $this->issued($this->documents->issue($request->user(), DocumentType::BOLETA, $data));
    }

    /** POST /api/v1/credit-notes — Nota de crédito (07) */
    public function creditNote(StoreNoteRequest $request)
    {
        return $this->issued($this->documents->issue($request->user(), DocumentType::NOTA_CREDITO, $request->validated()));
    }

    /** POST /api/v1/debit-notes — Nota de débito (08) */
    public function debitNote(StoreNoteRequest $request)
    {
        return $this->issued($this->documents->issue($request->user(), DocumentType::NOTA_DEBITO, $request->validated()));
    }

    private function issued($document)
    {
        $document->load(['items', 'company', 'affectedDocument']);

        $message = match (true) {
            $document->status->isAccepted() => 'Comprobante emitido y aceptado por SUNAT.',
            $document->status->value === 'rejected' => 'SUNAT rechazó el comprobante.',
            $document->status->value === 'error' => 'Comprobante registrado, pero no se pudo enviar a SUNAT. Reintenta con /send.',
            $document->status->value === 'pending' => 'Comprobante registrado y en cola de envío.',
            default => 'Comprobante registrado y firmado.',
        };

        return response()->json([
            'success' => $document->status->value !== 'rejected',
            'message' => $message,
            'data' => new DocumentResource($document),
        ], 201);
    }
}
