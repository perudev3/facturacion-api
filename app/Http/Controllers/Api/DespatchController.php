<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDespatchRequest;
use App\Http\Resources\DespatchResource;
use App\Models\Despatch;
use App\Services\Billing\DespatchService;
use App\Services\Pdf\PdfService;
use App\Services\Sunat\FileRepository;
use Illuminate\Http\Request;

class DespatchController extends Controller
{
    public function __construct(
        private readonly DespatchService $despatches,
        private readonly FileRepository $files,
    ) {}

    public function index(Request $request)
    {
        $items = $request->user()->despatches()
            ->with('company')
            ->when($request->estado, fn ($q, $v) => $q->where('status', $v))
            ->when($request->desde, fn ($q, $v) => $q->whereDate('issue_date', '>=', $v))
            ->when($request->hasta, fn ($q, $v) => $q->whereDate('issue_date', '<=', $v))
            ->latest('id')
            ->paginate($request->integer('per_page', 20));

        return DespatchResource::collection($items)->additional(['success' => true]);
    }

    public function store(StoreDespatchRequest $request)
    {
        $despatch = $this->despatches->issue($request->user(), $request->validated());

        return $this->ok(new DespatchResource($despatch->load('items')), 'Guía de remisión: '.$despatch->status->label(), 201);
    }

    public function show(Request $request, Despatch $despatch)
    {
        $this->authorizeDespatch($request, $despatch);

        return $this->ok(new DespatchResource($despatch->load('items')));
    }

    public function send(Request $request, Despatch $despatch)
    {
        $this->authorizeDespatch($request, $despatch);

        return $this->ok(new DespatchResource($this->despatches->send($despatch)->load('items')));
    }

    public function status(Request $request, Despatch $despatch)
    {
        $this->authorizeDespatch($request, $despatch);

        return $this->ok(new DespatchResource($this->despatches->checkStatus($despatch)->load('items')));
    }

    public function xml(Request $request, Despatch $despatch)
    {
        $this->authorizeDespatch($request, $despatch);
        $xml = $this->files->get($despatch->xml_path);
        abort_unless($xml, 404, 'XML no disponible.');

        return response($xml, 200, [
            'Content-Type' => 'application/xml',
            'Content-Disposition' => 'attachment; filename="'.$despatch->fileName().'.xml"',
        ]);
    }

    public function cdr(Request $request, Despatch $despatch)
    {
        $this->authorizeDespatch($request, $despatch);
        $zip = $this->files->get($despatch->cdr_path);
        abort_unless($zip, 404, 'CDR no disponible.');

        return response($zip, 200, [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => 'attachment; filename="R-'.$despatch->fileName().'.zip"',
        ]);
    }

    public function pdf(Request $request, Despatch $despatch, PdfService $pdf)
    {
        $this->authorizeDespatch($request, $despatch);

        return response($pdf->despatch($despatch), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$despatch->fileName().'.pdf"',
        ]);
    }

    private function authorizeDespatch(Request $request, Despatch $despatch): void
    {
        abort_unless($despatch->company_id === $request->user()->id, 404);
    }
}
