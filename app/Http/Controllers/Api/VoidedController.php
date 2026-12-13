<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\VoidRequest;
use App\Http\Resources\TicketDocumentResource;
use App\Models\Voided;
use App\Services\Billing\VoidedService;
use App\Services\Sunat\FileRepository;
use Illuminate\Http\Request;

class VoidedController extends Controller
{
    public function __construct(private readonly VoidedService $voideds) {}

    public function index(Request $request)
    {
        return TicketDocumentResource::collection(
            $request->user()->voideds()->latest('id')->paginate($request->integer('per_page', 20))
        )->additional(['success' => true]);
    }

    /**
     * Anula varios comprobantes de la misma fecha en una sola comunicación.
     * Facturas -> RA; boletas -> resumen diario con estado 3.
     */
    public function store(VoidRequest $request)
    {
        $company = $request->user();
        $entries = collect($request->validated('documentos'))->map(fn ($d) => [
            'document' => $company->documents()->where('uuid', $d['id'])->firstOrFail(),
            'reason' => $d['motivo'],
        ])->all();

        $result = $this->voideds->void($company, $entries);

        return $this->ok(new TicketDocumentResource($result), 'Anulación enviada. Consulta el estado del ticket para confirmarla.', 202);
    }

    public function show(Request $request, Voided $voided)
    {
        abort_unless($voided->company_id === $request->user()->id, 404);

        return $this->ok(new TicketDocumentResource($voided->load('items.document')));
    }

    public function status(Request $request, Voided $voided)
    {
        abort_unless($voided->company_id === $request->user()->id, 404);

        $voided = $this->voideds->checkStatus($voided);

        return $this->ok(new TicketDocumentResource($voided), $voided->status->label());
    }

    public function cdr(Request $request, Voided $voided, FileRepository $files)
    {
        abort_unless($voided->company_id === $request->user()->id, 404);
        $zip = $files->get($voided->cdr_path);
        abort_unless($zip, 404, 'CDR no disponible.');

        return response($zip, 200, ['Content-Type' => 'application/zip', 'Content-Disposition' => 'attachment; filename="R-'.$voided->fileName().'.zip"']);
    }
}
