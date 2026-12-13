<?php

namespace App\Services\Billing;

use InvalidArgumentException;

/**
 * Calcula los importes de cada ítem y los totales del comprobante siguiendo las
 * reglas de validación de SUNAT (UBL 2.1):
 *
 *  - Valor unitario y precio unitario con hasta 10 decimales.
 *  - Valor de venta, base imponible, IGV, ICBPER y totales redondeados a 2 decimales.
 *  - Operaciones gratuitas: valor unitario 0, valor referencial informado aparte y
 *    sin sumar al importe total.
 *
 * El cliente de la API puede enviar el precio con IGV (lo usual en un POS) o el
 * valor unitario sin IGV (lo usual en un ERP); el resto se deriva aquí.
 *
 * Clase sin dependencias de Laravel para poder probarla de forma aislada.
 */
class TaxCalculator
{
    public const GRAVADO = ['10', '11', '12', '13', '14', '15', '16'];
    public const EXONERADO = ['20', '21'];
    public const INAFECTO = ['30', '31', '32', '33', '34', '35', '36', '37'];
    public const EXPORTACION = ['40'];
    public const GRATUITO = ['11', '12', '13', '14', '15', '16', '21', '31', '32', '33', '34', '35', '36', '37'];

    public function __construct(
        private float $igvPercent = 18.0,
        private float $icbperFactor = 0.50,
    ) {}

    /**
     * @param  array  $item  [descripcion, cantidad, tipo_afectacion, precio_unitario|valor_unitario,
     *                       descuento?, icbper?, porcentaje_igv?, unidad?, codigo?, codigo_sunat?]
     */
    public function item(array $item): array
    {
        $affectation = (string) ($item['tipo_afectacion'] ?? '10');
        $quantity = (float) ($item['cantidad'] ?? 0);

        if ($quantity <= 0) {
            throw new InvalidArgumentException('La cantidad debe ser mayor a 0.');
        }
        if (! array_key_exists('valor_unitario', $item) && ! array_key_exists('precio_unitario', $item)) {
            throw new InvalidArgumentException('Cada ítem necesita precio_unitario o valor_unitario.');
        }

        $isGravado = in_array($affectation, self::GRAVADO, true);
        $isFree = in_array($affectation, self::GRATUITO, true);
        $percent = $isGravado ? (float) ($item['porcentaje_igv'] ?? $this->igvPercent) : 0.0;
        $rate = $percent / 100;

        $unitValue = isset($item['valor_unitario'])
            ? (float) $item['valor_unitario']
            : (float) $item['precio_unitario'] / (1 + $rate);
        $unitValue = round($unitValue, 10);

        $discount = round((float) ($item['descuento'] ?? 0), 2);
        $saleValue = round($quantity * $unitValue - $discount, 2);

        if ($saleValue < 0) {
            throw new InvalidArgumentException('El descuento no puede ser mayor al valor del ítem.');
        }

        $baseIgv = $saleValue;
        $igv = round($baseIgv * $rate, 2);

        $hasIcbper = ! empty($item['icbper']);
        $icbperFactor = $hasIcbper ? $this->icbperFactor : 0.0;
        $icbper = round($quantity * $icbperFactor, 2);

        $totalTaxes = round($igv + $icbper, 2);

        if ($isFree) {
            $unitPrice = 0.0;
            $freeValue = $unitValue;
            $unitValueXml = 0.0;
            $total = 0.0;
        } else {
            $unitPrice = isset($item['precio_unitario']) && ! isset($item['valor_unitario'])
                ? round((float) $item['precio_unitario'], 10)
                : round($unitValue * (1 + $rate), 10);
            $freeValue = 0.0;
            $unitValueXml = $unitValue;
            $total = round($saleValue + $totalTaxes, 2);
        }

        return [
            'code' => $item['codigo'] ?? null,
            'sunat_code' => $item['codigo_sunat'] ?? null,
            'description' => trim((string) ($item['descripcion'] ?? '')),
            'unit' => $item['unidad'] ?? 'NIU',
            'quantity' => $quantity,
            'igv_affectation' => $affectation,
            'igv_percent' => $isGravado ? $percent : 0.0,
            'unit_value' => $unitValueXml,
            'unit_price' => $unitPrice,
            'free_value' => $freeValue,
            'discount' => $discount,
            'base_igv' => $baseIgv,
            'igv' => $igv,
            'icbper' => $icbper,
            'icbper_factor' => $icbperFactor,
            'total_taxes' => $totalTaxes,
            'sale_value' => $saleValue,
            'total' => $total,
        ];
    }

    /**
     * @param  array<int, array>  $rawItems
     * @return array{items: array<int, array>, totals: array<string, float>}
     */
    public function document(array $rawItems): array
    {
        $items = [];
        $t = [
            'op_gravadas' => 0.0, 'op_exoneradas' => 0.0, 'op_inafectas' => 0.0,
            'op_exportacion' => 0.0, 'op_gratuitas' => 0.0, 'igv_gratuitas' => 0.0,
            'igv' => 0.0, 'icbper' => 0.0,
        ];

        foreach (array_values($rawItems) as $i => $raw) {
            $item = $this->item($raw);
            $item['line'] = $i + 1;
            $items[] = $item;

            $aff = $item['igv_affectation'];
            $t['icbper'] += $item['icbper'];

            if (in_array($aff, self::GRATUITO, true)) {
                $t['op_gratuitas'] += $item['sale_value'];
                $t['igv_gratuitas'] += $item['igv'];
                continue;
            }

            match (true) {
                in_array($aff, self::GRAVADO, true) => $t['op_gravadas'] += $item['sale_value'],
                in_array($aff, self::EXONERADO, true) => $t['op_exoneradas'] += $item['sale_value'],
                in_array($aff, self::INAFECTO, true) => $t['op_inafectas'] += $item['sale_value'],
                in_array($aff, self::EXPORTACION, true) => $t['op_exportacion'] += $item['sale_value'],
                default => throw new InvalidArgumentException("Tipo de afectación no soportado: {$aff}"),
            };
            $t['igv'] += $item['igv'];
        }

        $t = array_map(fn ($v) => round($v, 2), $t);

        $t['total_taxes'] = round($t['igv'] + $t['icbper'], 2);
        $t['sale_value'] = round($t['op_gravadas'] + $t['op_exoneradas'] + $t['op_inafectas'] + $t['op_exportacion'], 2);
        $t['subtotal'] = round($t['sale_value'] + $t['total_taxes'], 2);
        $t['total'] = $t['subtotal'];

        return ['items' => $items, 'totals' => $t];
    }
}
