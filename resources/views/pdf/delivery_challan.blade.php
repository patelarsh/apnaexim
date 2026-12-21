@extends('pdf.trade_document', ['showTotals' => false, 'hideFinancials' => true])
@section('body')
<table class="items">
  <thead>
    <tr>
      <th style="width:5%;">#</th>
      <th style="width:45%;">Particulars / Description of Goods</th>
      <th style="width:14%;">HS Code</th>
      <th class="num" style="width:12%;">Packages</th>
      <th class="num" style="width:12%;">Quantity</th>
      <th style="width:12%;">UOM</th>
    </tr>
  </thead>
  <tbody>
    @foreach($doc['items'] as $idx => $item)
    <tr>
      <td>{{ $idx + 1 }}</td>
      <td>{{ $item['description'] ?? '' }}</td>
      <td class="mono">{{ $item['hs_code'] ?? '-' }}</td>
      <td class="num">{{ $item['package_count'] ?? '-' }}</td>
      <td class="num">{{ number_format((float) ($item['quantity'] ?? 0), 2) }}</td>
      <td>{{ $item['uom_code'] ?? 'KG' }}</td>
    </tr>
    @endforeach
  </tbody>
</table>
<div class="section-box small">
  Not a tax invoice. Issued solely for movement/dispatch tracking of goods.
</div>
@endsection
