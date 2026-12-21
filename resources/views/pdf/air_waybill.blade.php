@extends('pdf.trade_document', ['showTotals' => false, 'hideFinancials' => true, 'showParties' => false])
@section('body')
<div class="section-box">
  <strong>Air Waybill:</strong> Carrier-issued air waybill for air cargo shipment. Official externally issued document. Distinct from internal drafts and exporter-issued documents.
</div>

<table class="items">
  <thead>
    <tr>
      <th style="width:5%;">#</th>
      <th style="width:40%;">Description of Goods</th>
      <th style="width:10%;">HS Code</th>
      <th class="num" style="width:10%;">Quantity</th>
      <th class="num" style="width:14%;">Packages</th>
      <th class="num" style="width:14%;">Gross Wt (kg)</th>
      <th class="num" style="width=18%;">CBM</th>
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
      <td class="num">{{ number_format((float) ($item['gross_weight_kg'] ?? 0), 2) }}</td>
      <td class="mono">{{ number_format((float) ($item['cbm'] ?? 0), 3) }}</td>
    </tr>
    @endforeach
  </tbody>
</table>

<div class="section-box">
  <strong>Carrier Note:</strong> This is a carrier-issued Air Waybill. Official externally issued document. Must remain clearly distinguished from exporter-issued shipping instructions and draft documents.
</div>

<div class="kv-table">
  <tr>
    <td><div class="label">Origin Airport</div>{{ $doc['port_of_loading'] ?? '-' }}</td>
    <td><div class="label">Destination Airport</div>{{ $doc['port_of_discharge'] ?? '-' }}</td>
  </tr>
  <tr>
    <td><div class="label">Flight Number</div>{{ $doc['vessel_flight'] ?? '-' }}</td>
    <td><div class="label">AWB Reference</div>{{ $doc['bl_awb_number'] ?? '-' }}</td>
  </tr>
  <tr>
    <td><div class="label">Total Gross Weight</div>{{ number_format((float) ($doc['total_gross_weight_kg'] ?? 0), 2) }} kg</td>
    <td><div class="label">Total CBM</div>{{ number_format((float) ($doc['total_cbm'] ?? 0), 3) }} CBM</td>
  </tr>
</div>
@endsection