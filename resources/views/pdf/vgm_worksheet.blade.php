@extends('pdf.trade_document', ['showTotals' => false, 'hideFinancials' => true])
@section('body')
<div class="info-block">
  <strong>VGM Preparation Worksheet:</strong> SOLAS Verified Gross Mass worksheet. Internal preparation document. Not a carrier-issued VGM certificate.
</div>

<table class="kv-grid">
  <tr>
    <td><div class="section-label">Shipment Reference</div>{{ $doc['shipment_reference'] ?? '-' }}</td>
    <td><div class="section-label">Container Number</div>{{ $doc['container_numbers'] ?? '-' }}</td>
  </tr>
  <tr>
    <td><div class="section-label">Seal Number</div>{{ $doc['seal_number'] ?? '-' }}</td>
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
      <th style="width:35%;">Item Description</th>
      <th class="num" style="width:12%;">Packages</th>
      <th class="num" style="width:16%;">Gross Wt (kg)</th>
      <th class="num" style="width:16%;">Tare Wt (kg)</th>
      <th class="num" style="width:16%;">VGM (kg)</th>
    </tr>
  </thead>
  <tbody>
    @foreach($doc['items'] as $idx => $item)
    <tr>
      <td>{{ $idx + 1 }}</td>
      <td>{{ $item['description'] ?? '' }}</td>
      <td class="num">{{ $item['package_count'] ?? '-' }}</td>
      <td class="num">{{ number_format((float) ($item['gross_weight_kg'] ?? 0), 2) }}</td>
      <td class="num">{{ number_format((float) ($item['tare_weight_kg'] ?? 0), 2) }}</td>
      <td class="num mono">{{ number_format((float) ($item['vgm_kg'] ?? (($item['gross_weight_kg'] ?? 0) + ($item['tare_weight_kg'] ?? 0))), 2) }}</td>
    </tr>
    @endforeach
  </tbody>
</table>

<div class="info-block">
  <strong>VGM Declaration:</strong> The Verified Gross Mass (VGM) has been determined using method {{ $doc['vgm_method'] ?? '1 (weighing)' }} as per SOLAS regulations. This worksheet is for internal preparation and recordkeeping. Final VGM submission is made to the carrier/terminal as required.
</div>
@endsection