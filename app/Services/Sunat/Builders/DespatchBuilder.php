<?php

namespace App\Services\Sunat\Builders;

use App\Models\Despatch;
use App\Models\DespatchItem;
use DateTime;
use Greenter\Model\Client\Client;
use Greenter\Model\Despatch\Despatch as GreenterDespatch;
use Greenter\Model\Despatch\DespatchDetail;
use Greenter\Model\Despatch\Direction;
use Greenter\Model\Despatch\Driver;
use Greenter\Model\Despatch\Shipment;
use Greenter\Model\Despatch\Transportist;
use Greenter\Model\Despatch\Vehicle;

/**
 * Guía de remisión remitente en el formato 2022 (UBL 2.1, API REST de SUNAT).
 */
class DespatchBuilder
{
    public function build(Despatch $despatch): GreenterDespatch
    {
        $despatch->loadMissing(['company', 'branch', 'items']);

        $shipment = (new Shipment())
            ->setCodTraslado($despatch->transfer_reason)
            ->setModTraslado($despatch->transport_mode)
            ->setFecTraslado(new DateTime($despatch->transfer_date->format('Y-m-d')))
            ->setPesoTotal($despatch->gross_weight)
            ->setUndPesoTotal($despatch->weight_unit)
            ->setPartida($this->direction($despatch->origin))
            ->setLlegada($this->direction($despatch->destination));

        if ($despatch->transfer_description) {
            $shipment->setDesTraslado($despatch->transfer_description);
        }

        if ($despatch->packages) {
            $shipment->setNumBultos($despatch->packages);
        }

        if ($despatch->transport_mode === '01' && $despatch->carrier) {
            // Transporte público: se identifica a la empresa transportista
            $shipment->setTransportista((new Transportist())
                ->setTipoDoc($despatch->carrier['tipo_doc'] ?? '6')
                ->setNumDoc($despatch->carrier['num_doc'])
                ->setRznSocial($despatch->carrier['razon_social'])
                ->setNroMtc($despatch->carrier['registro_mtc'] ?? null));
        }

        if ($despatch->transport_mode === '02') {
            // Transporte privado: vehículo y conductor(es)
            if ($despatch->vehicle) {
                $vehicle = (new Vehicle())->setPlaca($despatch->vehicle['placa']);

                if (! empty($despatch->vehicle['secundarios'])) {
                    $vehicle->setSecundarios(collect($despatch->vehicle['secundarios'])
                        ->map(fn (string $placa) => (new Vehicle())->setPlaca($placa))->all());
                }

                $shipment->setVehiculo($vehicle);
            }

            $shipment->setChoferes(collect($despatch->drivers ?? [])->values()->map(fn (array $d, int $i) => (new Driver())
                ->setTipo($i === 0 ? 'Principal' : 'Secundario')
                ->setTipoDoc($d['tipo_doc'] ?? '1')
                ->setNroDoc($d['num_doc'])
                ->setLicencia($d['licencia'])
                ->setNombres($d['nombres'])
                ->setApellidos($d['apellidos'])
            )->all());
        }

        $greenter = (new GreenterDespatch())
            ->setVersion('2022')
            ->setTipoDoc('09')
            ->setSerie($despatch->serie)
            ->setCorrelativo((string) $despatch->correlativo)
            ->setFechaEmision(new DateTime($despatch->issue_date->format('Y-m-d').' '.$despatch->issue_time))
            ->setCompany(CompanyBuilder::build($despatch->company, $despatch->branch))
            ->setDestinatario((new Client())
                ->setTipoDoc($despatch->recipient_doc_type)
                ->setNumDoc($despatch->recipient_doc_number)
                ->setRznSocial($despatch->recipient_name))
            ->setEnvio($shipment)
            ->setDetails($despatch->items->map(fn (DespatchItem $i) => $this->detail($i))->all());

        if ($despatch->observations) {
            $greenter->setObservacion($despatch->observations);
        }

        return $greenter;
    }

    private function direction(array $point): Direction
    {
        $direction = new Direction($point['ubigeo'], $point['direccion']);

        // Requeridos cuando el motivo es traslado entre establecimientos (04)
        if (! empty($point['ruc']) && method_exists($direction, 'setRuc')) {
            $direction->setRuc($point['ruc']);
        }
        if (! empty($point['cod_local']) && method_exists($direction, 'setCodLocal')) {
            $direction->setCodLocal($point['cod_local']);
        }

        return $direction;
    }

    private function detail(DespatchItem $item): DespatchDetail
    {
        $detail = (new DespatchDetail())
            ->setCantidad($item->quantity)
            ->setUnidad($item->unit)
            ->setDescripcion($item->description)
            ->setCodigo($item->code);

        if ($item->sunat_code) {
            $detail->setCodProdSunat($item->sunat_code);
        }

        return $detail;
    }
}
