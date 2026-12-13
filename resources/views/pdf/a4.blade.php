<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>{{ $doc->fileName() }}</title>
<style>
    @page { margin: 28px 32px; }
    * { font-family: DejaVu Sans, sans-serif; }
    body { font-size: 9.5px; color: #1f2937; }
    table { width: 100%; border-collapse: collapse; }
    .header td { vertical-align: top; }
    .company-name { font-size: 14px; font-weight: bold; margin-bottom: 4px; }
    .box { border: 1.5px solid #1f2937; border-radius: 6px; text-align: center; padding: 10px 6px; }
    .box .ruc { font-size: 12px; font-weight: bold; }
    .box .type { font-size: 12px; font-weight: bold; margin: 6px 0; background: #1f2937; color: #fff; padding: 4px 0; }
    .box .number { font-size: 13px; font-weight: bold; }
    .section { margin-top: 12px; border: 1px solid #d1d5db; border-radius: 4px; padding: 7px 9px; }
    .section td { padding: 1.5px 2px; }
    .label { font-weight: bold; width: 110px; }
    .items { margin-top: 12px; }
    .items th { background: #f3f4f6; border-bottom: 1.5px solid #1f2937; padding: 5px 4px; text-align: left; font-size: 8.5px; text-transform: uppercase; }
    .items td { border-bottom: 1px solid #e5e7eb; padding: 4px; }
    .right { text-align: right; }
    .center { text-align: center; }
    .totals td { padding: 2.5px 4px; }
    .totals .grand td { font-size: 11px; font-weight: bold; border-top: 1.5px solid #1f2937; }
    .legend { margin-top: 10px; font-weight: bold; }
    .footer { margin-top: 14px; font-size: 8px; color: #4b5563; }
    .muted { color: #6b7280; }
</style>
</head>
<body>
<table class="header">
    <tr>
        <td style="width: 62%">
            @if($logo)<img src="{{ $logo }}" style="max-height: 70px; max-width: 200px; margin-bottom: 6px;"><br>@endif
            <div class="company-name">{{ $company->nombre_comercial ?: $company->razon_social }}</div>
            @if($company->nombre_comercial)<div>{{ $company->razon_social }}</div>@endif
            <div>{{ $company->direccion }}</div>
            <div>{{ $company->distrito }} - {{ $company->provincia }} - {{ $company->departamento }}</div>
            @if($branch && $branch->code !== '0000')<div class="muted">Establecimiento: {{ $branch->direccion }}</div>@endif
            @if($company->telefono || $company->email)<div class="muted">{{ $company->telefono }} {{ $company->email }}</div>@endif
        </td>
        <td style="width: 38%">
            <div class="box">
                <div class="ruc">R.U.C. {{ $company->ruc }}</div>
                <div class="type">{{ $doc->document_type->label() }}</div>
                <div class="number">{{ $doc->serie }} - {{ str_pad($doc->correlativo, 8, '0', STR_PAD_LEFT) }}</div>
            </div>
        </td>
    </tr>
</table>

<div class="section">
    <table>
        <tr>
            <td class="label">{{ $doc->client_doc_type === '6' ? 'Razón social' : 'Cliente' }}:</td><td>{{ $doc->client_name }}</td>
            <td class="label">Fecha emisión:</td><td>{{ $doc->issue_date->format('d/m/Y') }} {{ substr($doc->issue_time, 0, 5) }}</td>
        </tr>
        <tr>
            <td class="label">{{ $identity[$doc->client_doc_type] ?? 'Documento' }}:</td><td>{{ $doc->client_doc_number }}</td>
            <td class="label">Moneda:</td><td>{{ config('sunat.catalogs.currencies.'.$doc->currency, $doc->currency) }}</td>
        </tr>
        <tr>
            <td class="label">Dirección:</td><td>{{ $doc->client_address ?: '-' }}</td>
            <td class="label">Forma de pago:</td><td>{{ $doc->payment_method === 'Credito' ? 'Crédito' : 'Contado' }}</td>
        </tr>
        @if($doc->due_date)
        <tr><td></td><td></td><td class="label">Vencimiento:</td><td>{{ $doc->due_date->format('d/m/Y') }}</td></tr>
        @endif
        @if($doc->document_type->isNote())
        <tr>
            <td class="label">Doc. modificado:</td><td>{{ config('sunat.catalogs.document_types.'.$doc->affected_document_type) }} {{ $doc->affected_document_number }}</td>
            <td class="label">Motivo:</td><td>{{ $doc->note_reason_code }} - {{ $doc->note_reason_description }}</td>
        </tr>
        @endif
        @if($doc->related_documents)
        <tr><td class="label">Guías:</td><td colspan="3">{{ collect($doc->related_documents)->pluck('numero')->implode(', ') }}</td></tr>
        @endif
    </table>
</div>

<table class="items">
    <thead>
        <tr>
            <th style="width: 6%">Cant.</th>
            <th style="width: 7%">Und.</th>
            <th style="width: 10%">Código</th>
            <th>Descripción</th>
            <th class="right" style="width: 11%">V. Unit.</th>
            <th class="right" style="width: 11%">P. Unit.</th>
            <th class="right" style="width: 9%">Dscto.</th>
            <th class="right" style="width: 11%">Importe</th>
        </tr>
    </thead>
    <tbody>
    @foreach($doc->items as $item)
        <tr>
            <td class="center">{{ rtrim(rtrim(number_format($item->quantity, 4, '.', ''), '0'), '.') }}</td>
            <td>{{ $item->unit }}</td>
            <td>{{ $item->code }}</td>
            <td>{{ $item->description }}@if($item->isFree()) <span class="muted">(gratuito)</span>@endif</td>
            <td class="right">{{ number_format($item->isFree() ? $item->free_value : $item->unit_value, 2) }}</td>
            <td class="right">{{ number_format($item->unit_price, 2) }}</td>
            <td class="right">{{ $item->discount > 0 ? number_format($item->discount, 2) : '' }}</td>
            <td class="right">{{ number_format($item->isFree() ? 0 : $item->total, 2) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<table style="margin-top: 12px;">
    <tr>
        <td style="width: 58%; vertical-align: top;">
            @foreach(($doc->legends ?? []) as $legend)
                <div class="legend">{{ $legend['code'] === '1000' ? 'SON: ' : '' }}{{ $legend['value'] }}</div>
            @endforeach

            @if($doc->detraction)
                <div class="section">
                    <strong>Operación sujeta al Sistema de Pago de Obligaciones Tributarias (SPOT)</strong><br>
                    Bien/servicio: {{ $doc->detraction['codigo'] }} - {{ config('sunat.catalogs.detraction_codes.'.$doc->detraction['codigo']) }}<br>
                    Cta. Banco de la Nación: {{ $doc->detraction['cuenta_banco'] }} &nbsp;
                    {{ $doc->detraction['porcentaje'] }}% = S/ {{ number_format($doc->detraction['monto'], 2) }}
                </div>
            @endif

            @if($doc->installments)
                <div class="section">
                    <strong>Cuotas</strong>
                    <table>
                        @foreach($doc->installments as $i => $c)
                            <tr><td>Cuota {{ $i + 1 }}</td><td>{{ \Carbon\Carbon::parse($c['fecha_pago'])->format('d/m/Y') }}</td><td class="right">{{ $symbol }} {{ number_format($c['monto'], 2) }}</td></tr>
                        @endforeach
                    </table>
                </div>
            @endif

            @if($doc->observations)
                <div class="section"><strong>Observaciones:</strong> {{ $doc->observations }}</div>
            @endif
        </td>
        <td style="width: 42%; vertical-align: top;">
            <table class="totals">
                @if($doc->op_gravadas > 0)<tr><td>Op. gravadas</td><td class="right">{{ $symbol }} {{ number_format($doc->op_gravadas, 2) }}</td></tr>@endif
                @if($doc->op_exoneradas > 0)<tr><td>Op. exoneradas</td><td class="right">{{ $symbol }} {{ number_format($doc->op_exoneradas, 2) }}</td></tr>@endif
                @if($doc->op_inafectas > 0)<tr><td>Op. inafectas</td><td class="right">{{ $symbol }} {{ number_format($doc->op_inafectas, 2) }}</td></tr>@endif
                @if($doc->op_exportacion > 0)<tr><td>Op. exportación</td><td class="right">{{ $symbol }} {{ number_format($doc->op_exportacion, 2) }}</td></tr>@endif
                @if($doc->op_gratuitas > 0)<tr><td>Op. gratuitas</td><td class="right">{{ $symbol }} {{ number_format($doc->op_gratuitas, 2) }}</td></tr>@endif
                <tr><td>IGV ({{ (float) config('sunat.igv') }}%)</td><td class="right">{{ $symbol }} {{ number_format($doc->igv, 2) }}</td></tr>
                @if($doc->icbper > 0)<tr><td>ICBPER</td><td class="right">{{ $symbol }} {{ number_format($doc->icbper, 2) }}</td></tr>@endif
                <tr class="grand"><td>IMPORTE TOTAL</td><td class="right">{{ $symbol }} {{ number_format($doc->total, 2) }}</td></tr>
            </table>
        </td>
    </tr>
</table>

<table class="footer">
    <tr>
        <td style="width: 90px;"><img src="{{ $qr }}" style="width: 85px; height: 85px;"></td>
        <td style="vertical-align: middle;">
            Representación impresa de la {{ mb_strtolower($doc->document_type->label()) }}.<br>
            Consulte su validez en www.sunat.gob.pe<br>
            Resumen (hash): {{ $doc->hash }}<br>
            @if($doc->status->isAccepted())Aceptado por SUNAT: {{ $doc->sunat_description }}@else<strong>Estado SUNAT: {{ $doc->status->label() }}</strong>@endif
            @if($company->environment->value === 'beta')<br><strong>DOCUMENTO DE PRUEBA - SIN VALOR TRIBUTARIO</strong>@endif
        </td>
    </tr>
</table>
</body>
</html>
