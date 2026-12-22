@extends('pdf.trade_document', ['showTotals' => false, 'hideFinancials' => true])
@section('body')
<div class="info-block">
  <strong>Phytosanitary Certificate:</strong> Government-issued document certifying spices are free from pests and diseases. Official externally issued document.
</div>

<table class="kv-grid">
  <tr>
    <td><div class="section-label">Exporter</div>{{ $doc['exporter']['legal_name'] ?? 'Issuing Organization' }}</td>
    <td><div class="section-label">Consignee</div>{{ $doc['consignee']['company_name'] ?? ($doc['buyer']['company_name'] ?? '-') }}</td>
  </tr>
  <tr>
    <td><div class="section-label">Country of Origin</div>{{ $doc['country_of_origin'] ?? 'India' }}</td>
    <td><div class="section-label">Destination Country</div>{{ $doc['country_of_destination'] ?? '-' }}</td>
  </tr>
  <tr>
    <td><div class="section-label">Port of Loading</div>{{ $doc['port_of_loading'] ?? '-' }}</td>
    <td><div class="section-label">Port of Discharge</div>{{ $doc['port_of_discharge'] ?? '-' }}</td>
  </tr>
</table>

<table class="items">
  <thead>
    <tr>
      <th style="width:5%;">#</th>
      <th style="width:45%;">Description of Goods</th>
      <th style="width:12%;">HS Code</th>
      <th class="num" style="width:12%;">Quantity</th>
      <th class="num" style="width:14%;">Packages</th>
      <th style="width:12%;">Botanical Name</th>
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
      <td class="small">{{ $item['botanical_name'] ?? '-' }}</td>
    </tr>
    @endforeach
  </tbody>
</table>

<div class="info-block">
  <strong>Treatment / Inspection:</strong> Products have been inspected and/or treated as per phytosanitary requirements. This is a draft record. Official Phytosanitary Certificate is issued by the Plant Quarantine authority.
</div>
@endsection