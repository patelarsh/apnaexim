@extends('pdf.trade_document', ['showTotals' => false, 'hideFinancials' => true])
@section('body')
<div class="section-box" style="margin-top:0; margin-bottom:8px;">
  Dear Sir/Madam, we advise dispatch of the consignment detailed below. Please arrange clearance and receipt upon arrival.
</div>
<table class="items">
  <thead>
    <tr>
      <th style="width:5%;">#</th>
      <th style="width:43%;">Description of Goods</th>
      <th style="width:12%;">HS Code</th>
      <th class="num" style="width:14%;">Quantity</th>
      <th class="num" style="width:12%;">Packages</th>
      <th class="num" style="width:14%;">Gross Wt (kg)</th>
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
    </tr>
    @endforeach
  </tbody>
</table>
@endsection
