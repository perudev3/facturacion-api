<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 8px 9px; }
    * { font-family: DejaVu Sans, sans-serif; }
    body { font-size: 7.5px; color: #000; }
    table { width: 100%; border-collapse: collapse; }
    .c { text-align: center; }
    .r { text-align: right; }
    .b { font-weight: bold; }
    .sep { border-top: 1px dashed #000; margin: 5px 0; }
    td { padding: 1px 0; vertical-align: top; }
</style>
</head>
<body>
<div class="c">
    @if($logo)<img src="{{ $logo }}" style="max-height: 45px; max-width: 150px;"><br>@endif
    <div class="b" style="font-size: 9px;">{{ $company->nombre_comercial ?: $company->razon_social }}</div>
    @if($company->nombre_comercial)<div>{{ $company->razon_social }}</div>@endif
    <div>RUC {{ $company->ruc }}</div>
    <div>{{ $branch->direccion ?? $company->direccion }}</div>
    <div class="sep"></div>
    <div class="b">{{ $doc->document_type->label() }}</div>
    <div class="b" style="font-size: 9px;">{{ $doc->number() }}</div>
</div>
<div class="sep"></div>
<div>Fecha: {{ $doc->issue_date->format('d/m/Y') }} {{ substr($doc->issue_time, 0, 5) }}</div>
<div>Cliente: {{ $doc->client_name }}</div>
<div>{{ $identity[$doc->client_doc_type] ?? 'Doc.' }}: {{ $doc->client_doc_number }}</div>
@if($doc->client_address)<div>Dir.: {{ $doc->client_address }}</div>@endif
@if($doc->document_type->isNote())
    <div>Modifica: {{ $doc->affected_document_number }}</div>
    <div>Motivo: {{ $doc->note_reason_description }}</div>
@endif
<div class="sep"></div>
<table>
    <tr class="b"><td>Descripción</td><td class="r">Total</td></tr>
    @foreach($doc->items as $item)
        <tr><td colspan="2">{{ $item->description }}</td></tr>
        <tr>
            <td>{{ rtrim(rtrim(number_format($item->quantity, 3, '.', ''), '0'), '.') }} {{ $item->unit }} x {{ number_format($item->unit_price, 2) }}</td>
            <td class="r">{{ number_format($item->isFree() ? 0 : $item->total, 2) }}</td>
        </tr>
    @endforeach
</table>
<div class="sep"></div>
<table>
    @if($doc->op_gravadas > 0)<tr><td>Op. gravadas</td><td class="r">{{ $symbol }} {{ number_format($doc->op_gravadas, 2) }}</td></tr>@endif
    @if($doc->op_exoneradas > 0)<tr><td>Op. exoneradas</td><td class="r">{{ $symbol }} {{ number_format($doc->op_exoneradas, 2) }}</td></tr>@endif
    @if($doc->op_inafectas > 0)<tr><td>Op. inafectas</td><td class="r">{{ $symbol }} {{ number_format($doc->op_inafectas, 2) }}</td></tr>@endif
    @if($doc->op_gratuitas > 0)<tr><td>Op. gratuitas</td><td class="r">{{ $symbol }} {{ number_format($doc->op_gratuitas, 2) }}</td></tr>@endif
    <tr><td>IGV</td><td class="r">{{ $symbol }} {{ number_format($doc->igv, 2) }}</td></tr>
    @if($doc->icbper > 0)<tr><td>ICBPER</td><td class="r">{{ $symbol }} {{ number_format($doc->icbper, 2) }}</td></tr>@endif
    <tr class="b" style="font-size: 9px;"><td>TOTAL</td><td class="r">{{ $symbol }} {{ number_format($doc->total, 2) }}</td></tr>
</table>
<div class="sep"></div>
@foreach(($doc->legends ?? []) as $legend)
    <div>{{ $legend['code'] === '1000' ? 'SON: ' : '' }}{{ $legend['value'] }}</div>
@endforeach
@if($doc->installments)
    <div class="sep"></div>
    <div class="b">Crédito - cuotas:</div>
    @foreach($doc->installments as $i => $c)
        <div>{{ $i + 1 }}) {{ \Carbon\Carbon::parse($c['fecha_pago'])->format('d/m/Y') }}: {{ $symbol }} {{ number_format($c['monto'], 2) }}</div>
    @endforeach
@endif
<div class="sep"></div>
<div class="c">
    <img src="{{ $qr }}" style="width: 95px; height: 95px;"><br>
    Hash: {{ $doc->hash }}<br>
    Representación impresa de la {{ mb_strtolower($doc->document_type->label()) }}.<br>
    Consulte en www.sunat.gob.pe
    @if($company->environment->value === 'beta')<br><span class="b">DOCUMENTO DE PRUEBA</span>@endif
</div>
</body>
</html>
