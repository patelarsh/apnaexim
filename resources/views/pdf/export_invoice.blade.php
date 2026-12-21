@extends('pdf.trade_document', ['showTotals' => true, 'showBank' => true, 'heading' => 'EXPORT TAX INVOICE'])
@section('body')
<div class="section-box" style="margin-top:0; margin-bottom:8px;">
  <strong>Export Declaration:</strong> Supply meant for export @if(!empty($doc['lut_reference'])) under Letter of Undertaking (LUT Ref: {{ $doc['lut_reference'] }}) without payment of integrated tax (IGST) @else with IGST status as recorded in customs filing @endif. Not a government-issued Shipping Bill.
</div>
<table class="items">
  <thead>
    <tr>
      <th style="width:4%;">#</th>
      <th style="width:36%;">Description of Goods</th>
      <th style="width:12%;">HS / ITC-HS</th>
      <th class="num" style="width:10%;">Qty</th>
      <th class="num" style="width:12%;">Rate ({{ $doc['currency_code'] }})</th>
      <th class="num" style="width:10%;">Tax %</th>
      <th class="num" style="width:16%;">Total ({{ $doc['currency_code'] }})</th>
    </tr>
  </thead>
  <tbody>
    @foreach($doc['items'] as $idx => $item)
    <tr>
      <td>{{ $idx + 1 }}</td>
      <td>{{ $item['description'] ?? '' }}</td>
      <td class="mono">{{ $item['hs_code'] ?? '-' }}</td>
      <td class="num">{{ number_format((float) ($item['quantity'] ?? 0), 2) }} {{ $item['uom_code'] ?? '' }}</td>
      <td class="num">{{ number_format((float) ($item['unit_price'] ?? 0), 2) }}</td>
      <td class="num">{{ number_format((float) ($item['tax_percent'] ?? 0), 2) }}%</td>
      <td class="num">{{ number_format((float) ($item['line_total'] ?? 0), 2) }}</td>
    </tr>
    @endforeach
  </tbody>
</table>
@endsection
