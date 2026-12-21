@extends('pdf.trade_document', ['showTotals' => false, 'hideFinancials' => true, 'showParties' => false])
@section('body')
<div class="section-box">
  <strong>Shipping Instructions:</strong> Exporter instructions for freight forwarder/carrier Bill of Lading preparation. This is a draft document prepared by the exporter and is NOT a carrier-issued Bill of Lading. For official BL, see the carrier-issued Bill of Lading document.
</div>

<table class="items">
  <thead>
    <tr>
      <th style="width:4%;">#</th>
      <th style="width:35%;">Cargo Description (for BL Draft)</th>
      <th style="width:10%;">HS Code</th>
      <th class="num" style="width:10%;">Packages</th>
      <th class="num" style="width:18%;">Net Wt (kg)</th>
      <th class="num" style="width:18%;">Gross Wt (kg)</th>
      <th class="num" style="width=15%;">CBM</th>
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

<div class="section-box">
  <strong>Forwarder Instruction Note:</strong> Please prepare Bill of Lading / Air Waybill draft strictly per the consignee, notify party, marks, and cargo weights above for exporter approval prior to issuance. Official externally issued documents must remain clearly distinguished from internal drafts.
</div>

<div class="kv-table">
  <tr>
    <td><div class="label">Port of Loading</div>{{ $doc['port_of_loading'] ?? '-' }}</td>
    <td><div class="label">Port of Discharge</div>{{ $doc['port_of_discharge'] ?? '-' }}</td>
  </tr>
  <tr>
    <td><div class="label">Final Destination</div>{{ $doc['final_destination'] ?? '-' }}</td>
    <td><div class="label">Shipment Mode</div>{{ $doc['shipment_mode'] ? strtoupper($doc['shipment_mode']) : '-' }}</td>
  </tr>
  <tr>
    <td><div class="label">Vessel / Flight</div>{{ $doc['vessel_flight'] ?? '-' }}</td>
    <td><div class="label">BL / AWB Ref</div>{{ $doc['bl_awb_number'] ?? '-' }}</td>
  </tr>
  <tr>
    <td><div class="label">Container / Seal</div>{{ $doc['container_numbers'] ?? '-' }} @if(!empty($doc['seal_number'])) / {{ $doc['seal_number'] }} @endif</td>
    <td><div class="label">Shipping Marks</div>{{ $doc['shipping_marks'] ?? '-' }}</td>
  </tr>
</div>
@endsection