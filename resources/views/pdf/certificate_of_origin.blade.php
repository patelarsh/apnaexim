@extends('pdf.trade_document', ['showTotals' => false, 'hideFinancials' => true])
@section('body')
<div class="info-block">
  <strong>Certificate of Origin:</strong> Government-issued document certifying country of origin for spice exports. Official externally issued document.
</div>

<table class="kv-grid">
  <tr>
    <td><div class="section-label">Exporter</div>{{ $doc['exporter']['legal_name'] ?? 'Issuing Organization' }}</td>
    <td><div class="section-label">GSTIN</div>{{ $doc['exporter']['gstin'] ?? '-' }}</td>
  </tr>
  <tr>
    <td><div class="section-label">Consignee</div>{{ $doc['consignee']['company_name'] ?? ($doc['buyer']['company_name'] ?? '-') }}</td>
    <td><div class="section-label">Country of Origin</div>{{ $doc['country_of_origin'] ?? 'India' }}</td>
  </tr>
  <tr>
    <td><div class="section-label">Port of Loading</div>{{ $doc['port_of_loading'] ?? '-' }}</td>
    <td><div class="section-label">Port of Discharge</div>{{ $doc['port_of_discharge'] ?? '-' }}</td>
  </tr>
  <tr>
    <td><div class="section-label">Destination Country</div>{{ $doc['country_of_destination'] ?? '-' }}</td>
    <td><div class="section-label">Vessel/Flight</div>{{ $doc['vessel_flight'] ?? '-' }}</td>
  </tr>
</table>

<table class="items">
  <thead>
    <tr>
      <th style="width:5%;">#</th>
      <th style="width:45%;">Description of Goods</th>
      <th style="width:12%;">HS Code</th>
      <th class="num" style="width:12%;">Quantity</th>
      <th class="num" style="width:14%;">Gross Wt (kg)</th>
      <th class="num" style="width:12%;">CBM</th>
    </tr>
  </thead>
  <tbody>
    @foreach($doc['items'] as $idx => $item)
    <tr>
      <td>{{ $idx + 1 }}</td>
      <td>{{ $item['description'] ?? '' }}</td>
      <td class="mono">{{ $item['hs_code'] ?? '-' }}</td>
      <td class="num">{{ number_format((float) ($item['quantity'] ?? 0), 2) }} {{ $item['uom_code'] ?? '' }}</td>
      <td class="num">{{ number_format((float) ($item['gross_weight_kg'] ?? 0), 2) }}</td>
      <td class="mono">{{ number_format((float) ($item['cbm'] ?? 0), 3) }}</td>
    </tr>
    @endforeach
  </tbody>
</table>

<div class="info-block">
  <strong>Declaration:</strong> We hereby declare that the goods described above originate in {{ $doc['country_of_origin'] ?? 'India' }} and that the particulars given are true and correct.
  <br><small style="color:#64748b;">This is a draft record. Official Certificate of Origin is issued by authorized government/chamber body.</small>
</div>
@endsection