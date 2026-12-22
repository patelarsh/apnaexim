@extends('pdf.trade_document', ['showTotals' => false, 'hideFinancials' => true])
@section('body')
<div class="info-block">
  <strong>Fumigation Certificate:</strong> Government-issued document certifying pest treatment for exported cargo. Official externally issued document.
</div>

<table class="kv-grid">
  <tr>
    <td><div class="section-label">Exporter</div>{{ $doc['exporter']['legal_name'] ?? 'Issuing Organization' }}</td>
    <td><div class="section-label">Consignee</div>{{ $doc['consignee']['company_name'] ?? ($doc['buyer']['company_name'] ?? '-') }}</td>
  </tr>
  <tr>
    <td><div class="section-label">Container / Seal</div>{{ $doc['container_numbers'] ?? '-' }} @if(!empty($doc['seal_number'])) / {{ $doc['seal_number'] }} @endif</td>
    <td><div class="section-label">Vessel/Flight</div>{{ $doc['vessel_flight'] ?? '-' }}</td>
  </tr>
  <tr>
    <td><div class="section-label">Port of Loading</div>{{ $doc['port_of_loading'] ?? '-' }}</td>
    <td><div class="section-label">Destination</div>{{ $doc['final_destination'] ?? '-' }}</td>
  </tr>
</table>

<table class="items">
  <thead>
    <tr>
      <th style="width:5%;">#</th>
      <th style="width:40%;">Commodity</th>
      <th style="width:12%;">HS Code</th>
      <th class="num" style="width:12%;">Quantity</th>
      <th class="num" style="width:15%;">Packages</th>
      <th style="width:16%;">Treatment Type</th>
    </tr>
  </thead>
  <tbody>
    @foreach($doc['items'] as $idx => $item)
    <tr>
      <td>{{ $idx + 1 }}</td>
      <td>{{ $item['description'] ?? '' }}</td>
      <td class="mono">{{ $item['hs_code'] ?? '-' }}</td>
      <td class="num">{{ number_format((float) ($item['quantity'] ?? 0), 2) }} {{ $item['uom_code'] ?? '' }}</td>
      <td class="num">{{ $item['package_count'] ?? '-' }}</td>
      <td class="small">{{ $item['treatment_type'] ?? 'Fumigation' }}</td>
    </tr>
    @endforeach
  </tbody>
</table>

<div class="info-block">
  <strong>Certification:</strong> The above goods have been fumigated/treated as required. This is a draft record. Official Fumigation Certificate is issued by the authorized fumigation agency/government authority.
</div>
@endsection