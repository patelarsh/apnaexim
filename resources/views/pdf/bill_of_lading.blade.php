@extends('pdf.trade_document', ['showTotals' => false, 'hideFinancials' => true, 'showParties' => false])
@section('body')
<div class="info-block" style="margin-top:0;">
  <strong>Bill of Lading Draft:</strong> Prepared by exporter for carrier/forwarder BL verification. Not a carrier-issued Bill of Lading.
</div>

<table class="items">
  <thead>
    <tr>
      <th style="width:4%;">#</th>
      <th style="width:36%;">Cargo Description (for BL Draft)</th>
      <th style="width:10%;">HS Code</th>
      <th class="num" style="width:10%;">Packages</th>
      <th class="num" style="width:14%;">Net Wt (kg)</th>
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
      <td class="num">{{ $item['package_count'] ?? '-' }}</td>
      <td class="num">{{ number_format((float) ($item['net_weight_kg'] ?? 0), 2) }}</td>
      <td class="num">{{ number_format((float) ($item['gross_weight_kg'] ?? 0), 2) }}</td>
      <td class="mono">{{ number_format((float) ($item['cbm'] ?? 0), 3) }}</td>
    </tr>
    @endforeach
  </tbody>
</table>

<div class="info-block">
  <strong>Forwarder Instruction Note:</strong> Please prepare Bill of Lading / Air Waybill draft strictly per the consignee, notify party, marks, and cargo weights above for exporter approval prior to issuance.
</div>

<table class="kv-grid" style="margin-top:8px;">
  <tr>
    <td><div class="section-label">Port of Loading</div>{{ $doc['port_of_loading'] ?? '-' }}</td>
    <td><div class="section-label">Port of Discharge</div>{{ $doc['port_of_discharge'] ?? '-' }}</td>
  </tr>
  <tr>
    <td><div class="section-label">Final Destination</div>{{ $doc['final_destination'] ?? '-' }}</td>
    <td><div class="section-label">Shipment Mode</div>{{ !empty($doc['shipment_mode']) ? strtoupper((string) $doc['shipment_mode']) : '-' }}</td>
  </tr>
  <tr>
    <td><div class="section-label">Vessel / Flight</div>{{ $doc['vessel_flight'] ?? '-' }}</td>
    <td><div class="section-label">BL / AWB Ref</div>{{ $doc['bl_awb_number'] ?? '-' }}</td>
  </tr>
  <tr>
    <td><div class="section-label">Container / Seal</div>{{ $doc['container_numbers'] ?? '-' }} @if(!empty($doc['seal_number'])) / {{ $doc['seal_number'] }} @endif</td>
    <td><div class="section-label">Shipping Marks</div>{{ $doc['shipping_marks'] ?? '-' }}</td>
  </tr>
</table>
@endsection