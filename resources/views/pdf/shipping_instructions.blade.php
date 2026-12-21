@extends('pdf.trade_document', ['showTotals' => false, 'hideFinancials' => true])
@section('body')
<table class="items">
  <thead>
    <tr>
      <th style="width:4%;">#</th>
      <th style="width:40%;">Cargo Description (for BL Draft)</th>
      <th style="width:12%;">HS Code</th>
      <th class="num" style="width:12%;">Packages</th>
      <th class="num" style="width:16%;">Net Wt (kg)</th>
      <th class="num" style="width:16%;">Gross Wt (kg)</th>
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
    </tr>
    @endforeach
  </tbody>
</table>
<div class="section-box">
  <strong>Forwarder Instruction Note:</strong> Please prepare Bill of Lading / Air Waybill draft strictly per the consignee, notify party, marks, and cargo weights above for exporter approval prior to issuance.
</div>
@endsection
