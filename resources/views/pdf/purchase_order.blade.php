@extends('pdf.trade_document', ['showTotals' => true, 'showBank' => false, 'buyerLabel' => 'Supplier / Vendor', 'consigneeLabel' => 'Deliver To'])
@section('body')
<table class="items">
  <thead>
    <tr>
      <th style="width:5%;">#</th>
      <th style="width:41%;">Item Description</th>
      <th style="width:12%;">HS Code</th>
      <th class="num" style="width:12%;">Ordered Qty</th>
      <th style="width:8%;">UOM</th>
      <th class="num" style="width:11%;">Unit Rate</th>
      <th class="num" style="width:11%;">Line Total</th>
    </tr>
  </thead>
  <tbody>
    @foreach($doc['items'] as $idx => $item)
    <tr>
      <td>{{ $idx + 1 }}</td>
      <td>{{ $item['description'] ?? '' }}</td>
      <td class="mono">{{ $item['hs_code'] ?? '-' }}</td>
      <td class="num">{{ number_format((float) ($item['quantity'] ?? 0), 2) }}</td>
      <td>{{ $item['uom_code'] ?? 'KG' }}</td>
      <td class="num">{{ number_format((float) ($item['unit_price'] ?? 0), 2) }}</td>
      <td class="num">{{ number_format((float) ($item['line_total'] ?? 0), 2) }}</td>
    </tr>
    @endforeach
  </tbody>
</table>
@endsection
