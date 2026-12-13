<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TicketDocumentResource;
use App\Models\Summary;
use App\Services\Billing\SummaryService;
use App\Services\Sunat\FileRepository;
use Carbon\Carbon;
use Illuminate\Http\Request;

class SummaryController extends Controller
{
    public function __construct(private readonly SummaryService $summaries) {}

    public function index(Request $request)
    {
        return TicketDocumentResource::collection(
            $request->user()->summaries()->latest('id')->paginate($request->integer('per_page', 20))
        )->additional(['success' => true]);
    }

    /** Genera y envía el resumen diario con las boletas pendientes de una fecha. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'fecha' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);

        $summary = $this->summaries->createForDate($request->user(), Carbon::parse($data['fecha']));

        return $this->ok(new TicketDocumentResource($summary), 'Resumen enviado. Consulta su ticket en unos segundos.', 202);
    }

    public function show(Request $request, Summary $summary)
    {
        abort_unless($summary->company_id === $request->user()->id, 404);

        return $this->ok(new TicketDocumentResource($summary->load('items.document')));
    }

    public function status(Request $request, Summary $summary)
    {
        abort_unless($summary->company_id === $request->user()->id, 404);

        $summary = $this->summaries->checkStatus($summary);

        return $this->ok(new TicketDocumentResource($summary), $summary->status->label());
    }

    public function cdr(Request $request, Summary $summary, FileRepository $files)
    {
        abort_unless($summary->company_id === $request->user()->id, 404);
        $zip = $files->get($summary->cdr_path);
        abort_unless($zip, 404, 'CDR no disponible.');

        return response($zip, 200, ['Content-Type' => 'application/zip', 'Content-Disposition' => 'attachment; filename="R-'.$summary->fileName().'.zip"']);
    }
}
