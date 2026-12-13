<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 28px 32px; }
    * { font-family: DejaVu Sans, sans-serif; }
    body { font-size: 9.5px; color: #1f2937; }
    table { width: 100%; border-collapse: collapse; }
    .box { border: 1.5px solid #1f2937; border-radius: 6px; text-align: center; padding: 10px 6px; }
    .box .type { font-size: 11px; font-weight: bold; margin: 6px 0; background: #1f2937; color: #fff; padding: 4px 0; }
    .section { margin-top: 10px; border: 1px solid #d1d5db; border-radius: 4px; padding: 7px 9px; }
    .title { font-weight: bold; text-transform: uppercase; font-size: 8.5px; margin-bottom: 4px; }
    .label { font-weight: bold; width: 120px; }
    .items th { background: #f3f4f6; border-bottom: 1.5px solid #1f2937; padding: 5px 4px; text-align: left; font-size: 8.5px; }
    .items td { border-bottom: 1px solid #e5e7eb; padding: 4px; }
    .footer { margin-top: 14px; font-size: 8px; color: #4b5563; }
</style>
</head>
<body>
<table>
    <tr>
        <td style="width: 62%; vertical-align: top;">
            @if($logo)<img src="{{ $logo }}" style="max-height: 70px; max-width: 200px;"><br>@endif
            <div style="font-size: 14px; font-weight: bold;">{{ $company->razon_social }}</div>
            <div>{{ $company->direccion }}</div>
            <div>{{ $company->distrito }} - {{ $company->provincia }} - {{ $company->departamento }}</div>
        </td>
        <td style="width: 38%;">
            <div class="box">
                <div style="font-size: 12px; font-weight: bold;">R.U.C. {{ $company->ruc }}</div>
                <div class="type">GUÍA DE REMISIÓN ELECTRÓNICA REMITENTE</div>
                <div style="font-size: 13px; font-weight: bold;">{{ $doc->serie }} - {{ str_pad($doc->correlativo, 8, '0', STR_PAD_LEFT) }}</div>
            </div>
        </td>
    </tr>
</table>

<div class="section">
    <div class="title">Destinatario</div>
    <table>
        <tr><td class="label">Razón social:</td><td>{{ $doc->recipient_name }}</td><td class="label">Documento:</td><td>{{ $doc->recipient_doc_number }}</td></tr>
    </table>
</div>

<div class="section">
    <div class="title">Datos del traslado</div>
    <table>
        <tr><td class="label">Fecha emisión:</td><td>{{ $doc->issue_date->format('d/m/Y') }}</td><td class="label">Inicio traslado:</td><td>{{ $doc->transfer_date->format('d/m/Y') }}</td></tr>
        <tr><td class="label">Motivo:</td><td>{{ $reasons[$doc->transfer_reason] ?? $doc->transfer_reason }}{{ $doc->transfer_description ? ' - '.$doc->transfer_description : '' }}</td><td class="label">Modalidad:</td><td>{{ $modes[$doc->transport_mode] ?? $doc->transport_mode }}</td></tr>
        <tr><td class="label">Peso bruto:</td><td>{{ $doc->gross_weight }} {{ $doc->weight_unit }}</td><td class="label">Bultos:</td><td>{{ $doc->packages ?? '-' }}</td></tr>
        <tr><td class="label">Punto de partida:</td><td colspan="3">{{ $doc->origin['ubigeo'] }} - {{ $doc->origin['direccion'] }}</td></tr>
        <tr><td class="label">Punto de llegada:</td><td colspan="3">{{ $doc->destination['ubigeo'] }} - {{ $doc->destination['direccion'] }}</td></tr>
    </table>
</div>

<div class="section">
    <div class="title">Transporte</div>
    <table>
        @if($doc->carrier)
            <tr><td class="label">Transportista:</td><td>{{ $doc->carrier['razon_social'] }} - RUC {{ $doc->carrier['num_doc'] }}</td><td class="label">Reg. MTC:</td><td>{{ $doc->carrier['registro_mtc'] ?? '-' }}</td></tr>
        @endif
        @if($doc->vehicle)
            <tr><td class="label">Vehículo:</td><td colspan="3">{{ $doc->vehicle['placa'] }}{{ !empty($doc->vehicle['secundarios']) ? ' / '.implode(', ', $doc->vehicle['secundarios']) : '' }}</td></tr>
        @endif
        @foreach(($doc->drivers ?? []) as $d)
            <tr><td class="label">Conductor:</td><td>{{ $d['nombres'] }} {{ $d['apellidos'] }} - {{ $d['num_doc'] }}</td><td class="label">Licencia:</td><td>{{ $d['licencia'] }}</td></tr>
        @endforeach
    </table>
</div>

<table class="items" style="margin-top: 12px;">
    <thead><tr><th style="width: 6%">N°</th><th style="width: 14%">Código</th><th>Descripción</th><th style="width: 10%">Unidad</th><th style="width: 12%">Cantidad</th></tr></thead>
    <tbody>
    @foreach($doc->items as $item)
        <tr><td>{{ $item->line }}</td><td>{{ $item->code }}</td><td>{{ $item->description }}</td><td>{{ $item->unit }}</td><td>{{ rtrim(rtrim(number_format($item->quantity, 3, '.', ''), '0'), '.') }}</td></tr>
    @endforeach
    </tbody>
</table>

@if($doc->observations)<div class="section"><strong>Observaciones:</strong> {{ $doc->observations }}</div>@endif

<table class="footer">
    <tr>
        <td style="width: 90px;"><img src="{{ $qr }}" style="width: 85px; height: 85px;"></td>
        <td>Representación impresa de la guía de remisión electrónica remitente.<br>Hash: {{ $doc->hash }}<br>Estado SUNAT: {{ $doc->status->label() }} {{ $doc->sunat_description }}</td>
    </tr>
</table>
</body>
</html>
