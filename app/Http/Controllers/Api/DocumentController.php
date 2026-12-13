<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\VoidRequest;
use App\Http\Resources\DocumentResource;
use App\Http\Resources\TicketDocumentResource;
use App\Models\Document;
use App\Services\Billing\DocumentService;
use App\Services\Billing\VoidedService;
use App\Services\Pdf\PdfService;
use App\Services\Sunat\FileRepository;
use App\Services\Sunat\SunatService;
use Illuminate\Http\Request;

/**
 * Consulta y acciones sobre comprobantes ya emitidos.
 */
class DocumentController extends Controller
{
    public function __construct(
        private readonly DocumentService $documents,
        private readonly FileRepository $files,
    ) {}

    public function index(Request $request)
    {
        $request->validate([
            'tipo' => ['nullable', 'in:01,03,07,08'],
            'estado' => ['nullable', 'string'],
            'serie' => ['nullable', 'string', 'size:4'],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d'],
            'cliente' => ['nullable', 'string', 'max:100'],
            'external_id' => ['nullable', 'string'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $documents = $request->user()->documents()
            ->with('company')
            ->when($request->tipo, fn ($q, $v) => $q->where('document_type', $v))
            ->when($request->estado, fn ($q, $v) => $q->where('status', $v))
            ->when($request->serie, fn ($q, $v) => $q->where('serie', strtoupper($v)))
            ->when($request->desde, fn ($q, $v) => $q->whereDate('issue_date', '>=', $v))
            ->when($request->hasta, fn ($q, $v) => $q->whereDate('issue_date', '<=', $v))
            ->when($request->external_id, fn ($q, $v) => $q->where('external_id', $v))
            ->when($request->cliente, fn ($q, $v) => $q->where(fn ($q) => $q
                ->where('client_doc_number', $v)
                ->orWhere('client_name', 'like', "%{$v}%")))
            ->latest('id')
            ->paginate($request->integer('per_page', 20));

        return DocumentResource::collection($documents)->additional(['success' => true]);
    }

    public function show(Request $request, Document $document)
    {
        $this->authorizeDocument($request, $document);

        return $this->ok(new DocumentResource($document->load(['items', 'company', 'affectedDocument'])));
    }

    /** Busca por número: GET /documents/find/01/F001-25 */
    public function findByNumber(Request $request, string $type, string $number)
    {
        [$serie, $correlativo] = array_pad(explode('-', strtoupper($number)), 2, 0);

        $document = $request->user()->documents()
            ->where('document_type', $type)->where('serie', $serie)->where('correlativo', (int) $correlativo)
            ->firstOrFail();

        return $this->ok(new DocumentResource($document->load(['items', 'company', 'affectedDocument'])));
    }

    public function send(Request $request, Document $document)
    {
        $this->authorizeDocument($request, $document);

        $document = $this->documents->resend($document);

        return $this->ok(new DocumentResource($document->load(['items', 'company'])), $document->status->label());
    }

    /** Consulta el CDR en SUNAT (producción): útil ante error 1033 o pérdida del CDR. */
    public function consultCdr(Request $request, Document $document, SunatService $sunat)
    {
        $this->authorizeDocument($request, $document);

        $response = $sunat->consultCdr($document);

        return $this->ok($response->toArray(), $response->description ?? 'Consulta realizada.');
    }

    /** Anula un comprobante aceptado (baja para facturas, resumen para boletas). */
    public function void(Request $request, Document $document, VoidedService $voided)
    {
        $this->authorizeDocument($request, $document);

        $data = $request->validate(['motivo' => ['required', 'string', 'min:3', 'max:100']]);

        $result = $voided->void($request->user(), [['document' => $document, 'reason' => $data['motivo']]]);

        return $this->ok(new TicketDocumentResource($result), 'Anulación enviada. Consulta el estado del ticket para confirmarla.', 202);
    }

    public function xml(Request $request, Document $document)
    {
        $this->authorizeDocument($request, $document);

        $xml = $this->files->get($document->xml_path);
        abort_unless($xml, 404, 'XML no disponible.');

        return response($xml, 200, [
            'Content-Type' => 'application/xml',
            'Content-Disposition' => 'attachment; filename="'.$document->fileName().'.xml"',
        ]);
    }

    public function cdr(Request $request, Document $document)
    {
        $this->authorizeDocument($request, $document);

        $zip = $this->files->get($document->cdr_path);
        abort_unless($zip, 404, 'CDR no disponible.');

        return response($zip, 200, [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => 'attachment; filename="R-'.$document->fileName().'.zip"',
        ]);
    }

    public function pdf(Request $request, Document $document, PdfService $pdf)
    {
        $this->authorizeDocument($request, $document);

        $format = $request->query('formato', 'a4') === 'ticket' ? 'ticket' : 'a4';
        $content = $pdf->document($document, $format);

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($request->boolean('download') ? 'attachment' : 'inline').'; filename="'.$document->fileName().'.pdf"',
        ]);
    }

    private function authorizeDocument(Request $request, Document $document): void
    {
        abort_unless($document->company_id === $request->user()->id, 404);
    }
}
