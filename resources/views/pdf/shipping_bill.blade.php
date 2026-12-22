@extends('pdf.trade_document', ['showTotals' => false, 'hideFinancials' => true, 'showParties' => false])
@section('body')
<table class="kv-grid">
  <tr>
    <td><div class="section-label">Exporter</div>{{ $doc['exporter']['legal_name'] ?? 'Issuing Organization' }}</td>
    <td><div class="section-label">GSTIN</div>{{ $doc['exporter']['gstin'] ?? '-' }}</td>
  </tr>
  <tr>
    <td><div class="section-label">IEC Code</div>{{ $doc['exporter']['iec'] ?? '-' }}</td>
    <td><div class="section-label">Port of Loading</div>{{ $doc['port_of_loading'] ?? '-' }}</td>
  </tr>
  <tr>
    <td><div class="section-label">Final Destination</div>{{ $doc['final_destination'] ?? '-' }}</td>
    <td><div class="section-label">Shipment Mode</div>{{ !empty($doc['shipment_mode']) ? strtoupper((string) $doc['shipment_mode']) : '-' }}</td>
  </tr>
</table>

<table class="items">
  <thead>
    <tr>
      <th style="width:5%;">#</th>
      <th style="width:45%;">Description of Goods</th>
      <th style="width:10%;">HS Code</th>
      <th class="num" style="width:10%;">Quantity</th>
      <th class="num" style="width:14%;">Package Type</th>
      <th class="num" style="width:16%;">Gross Wt (kg)</th>
    </tr>
  </thead>
  <tbody>
    @foreach($doc['items'] as $idx => $item)
    <tr>
      <td>{{ $idx + 1 }}</td>
      <td>{{ $item['description'] ?? '' }}</td>
      <td class="mono">{{ $item['hs_code'] ?? '-' }}</td>
      <td class="num">{{ number_format((float) ($item['quantity'] ?? 0), 2) }} {{ $item['uom_code'] ?? '' }}</td>
      <td class="mono">{{ $item['package_type'] ?? '-' }}</td>
      <td class="num">{{ number_format((float) ($item['gross_weight_kg'] ?? 0), 2) }}</td>
    </tr>
    @endforeach
  </tbody>
</table>

<div class="info-block">
  <strong>Customs Preparation Note:</strong> Exporter-prepared worksheet for CHA/ICEGATE filing. Official Shipping Bill is issued by customs authority upon verification.
</div>
@endsection