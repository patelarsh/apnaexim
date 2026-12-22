@extends('pdf.trade_document', ['showTotals' => false, 'hideFinancials' => true, 'showParties' => false])
@section('body')
<div class="info-block" style="margin-top:0;">
  <strong>Air Waybill Draft:</strong> Preparation draft for air freight forwarder review. Official Air Waybill is issued by the carrier.
</div>

<table class="items">
  <thead>
    <tr>
      <th style="width:5%;">#</th>
      <th style="width:37%;">Description of Goods</th>
      <th style="width:10%;">HS Code</th>
      <th class="num" style="width:12%;">Quantity</th>
      <th class="num" style="width:10%;">Packages</th>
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
      <td class="num">{{ $item['package_count'] ?? '-' }}</td>
      <td class="num">{{ number_format((float) ($item['gross_weight_kg'] ?? 0), 2) }}</td>
      <td class="mono">{{ number_format((float) ($item['cbm'] ?? 0), 3) }}</td>
    </tr>
    @endforeach
  </tbody>
</table>

<table class="kv-grid" style="margin-top:8px;">
  <tr>
    <td><div class="section-label">Origin Airport</div>{{ $doc['port_of_loading'] ?? '-' }}</td>
    <td><div class="section-label">Destination Airport</div>{{ $doc['port_of_discharge'] ?? '-' }}</td>
  </tr>
  <tr>
    <td><div class="section-label">Flight Number</div>{{ $doc['vessel_flight'] ?? '-' }}</td>
    <td><div class="section-label">AWB Reference</div>{{ $doc['bl_awb_number'] ?? '-' }}</td>
  </tr>
  <tr>
    <td><div class="section-label">Total Gross Weight</div>{{ number_format((float) ($doc['total_gross_weight_kg'] ?? 0), 2) }} kg</td>
    <td><div class="section-label">Total CBM</div>{{ number_format((float) ($doc['total_cbm'] ?? 0), 3) }} CBM</td>
  </tr>
</table>
@endsection