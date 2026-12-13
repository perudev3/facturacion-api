<?php

namespace App\Services\Billing;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Exceptions\BillingException;
use App\Models\Company;
use App\Models\Despatch;
use App\Services\Sunat\SunatService;
use Illuminate\Support\Facades\DB;

class DespatchService
{
    public function __construct(
        private readonly SeriesResolver $series,
        private readonly SunatService $sunat,
    ) {}

    public function issue(Company $company, array $data): Despatch
    {
        $this->validateTransport($data);

        $despatch = DB::transaction(function () use ($company, $data) {
            $series = $this->series->next($company, DocumentType::GUIA_REMISION, $data['serie']);

            /** @var Despatch $despatch */
            $despatch = $company->despatches()->create([
                'branch_id' => $series->branch_id,
                'serie' => $series->serie,
                'correlativo' => $series->correlativo,
                'issue_date' => $data['fecha_emision'] ?? now()->toDateString(),
                'issue_time' => $data['hora_emision'] ?? now()->format('H:i:s'),
                'external_id' => $data['external_id'] ?? null,
                'recipient_doc_type' => (string) $data['destinatario']['tipo_doc'],
                'recipient_doc_number' => $data['destinatario']['num_doc'],
                'recipient_name' => $data['destinatario']['razon_social'],
                'transfer_reason' => $data['traslado']['motivo'],
                'transfer_description' => $data['traslado']['descripcion'] ?? null,
                'transport_mode' => $data['traslado']['modalidad'],
                'transfer_date' => $data['traslado']['fecha'],
                'gross_weight' => $data['traslado']['peso_total'],
                'weight_unit' => $data['traslado']['unidad_peso'] ?? 'KGM',
                'packages' => $data['traslado']['bultos'] ?? null,
                'origin' => $data['partida'],
                'destination' => $data['llegada'],
                'carrier' => $data['transportista'] ?? null,
                'vehicle' => $data['vehiculo'] ?? null,
                'drivers' => $data['conductores'] ?? null,
                'related_document' => $data['documento_relacionado'] ?? null,
                'observations' => $data['observaciones'] ?? null,
                'status' => DocumentStatus::REGISTERED,
            ]);

            foreach (array_values($data['items']) as $i => $item) {
                $despatch->items()->create([
                    'line' => $i + 1,
                    'code' => $item['codigo'] ?? null,
                    'sunat_code' => $item['codigo_sunat'] ?? null,
                    'description' => $item['descripcion'],
                    'unit' => $item['unidad'] ?? 'NIU',
                    'quantity' => $item['cantidad'],
                ]);
            }

            return $this->sunat->signDespatch($despatch->load(['company', 'branch', 'items']));
        });

        $mode = $data['envio'] ?? config('sunat.send_mode', 'sync');

        if ($mode !== 'none') {
            $this->send($despatch);
        }

        return $despatch->refresh();
    }

    /** Envía la guía y, si SUNAT ya la procesó, trae el CDR en la misma llamada. */
    public function send(Despatch $despatch): Despatch
    {
        if ($despatch->ticket && $despatch->status === DocumentStatus::PENDING) {
            throw new BillingException('La guía ya tiene ticket '.$despatch->ticket.'. Consulta su estado en lugar de reenviarla.');
        }

        if (! $despatch->status->canBeSent()) {
            throw new BillingException("La guía está en estado '{$despatch->status->label()}' y no puede reenviarse.");
        }

        $response = $this->sunat->sendDespatch($despatch);

        if ($response->ticket) {
            sleep(2); // SUNAT suele procesar la GRE en 1-3 segundos
            $this->sunat->despatchStatus($despatch->refresh());
        }

        return $despatch->refresh();
    }

    public function checkStatus(Despatch $despatch): Despatch
    {
        if (! $despatch->ticket) {
            throw new BillingException('La guía aún no tiene ticket. Envíala primero.');
        }

        $this->sunat->despatchStatus($despatch);

        return $despatch->refresh();
    }

    private function validateTransport(array $data): void
    {
        $mode = $data['traslado']['modalidad'];

        if ($mode === '01' && empty($data['transportista'])) {
            throw new BillingException('En transporte público (01) debes indicar el transportista.');
        }

        if ($mode === '02' && (empty($data['vehiculo']) || empty($data['conductores']))) {
            throw new BillingException('En transporte privado (02) debes indicar vehículo y al menos un conductor.');
        }

        if ($data['traslado']['motivo'] === '04' && (empty($data['partida']['cod_local']) || empty($data['llegada']['cod_local']))) {
            throw new BillingException('En traslado entre establecimientos (04) indica cod_local en partida y llegada.');
        }
    }
}
