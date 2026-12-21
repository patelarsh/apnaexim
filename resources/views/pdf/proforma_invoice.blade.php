@extends('pdf.trade_document', ['showTotals' => true, 'showBank' => true])
@section('body')
<div class="info-block" style="margin-top:0; margin-bottom:8px;">
  <strong>Proforma Notice:</strong> Preliminary commercial offer for buyer confirmation, import permit, or Letter of Credit opening. Not a finalized accounting invoice.
</div>
<table class="items">
  <thead>
    <tr>
      <th style="width:5%;">#</th>
      <th style="width:39%;">Description of Goods</th>
      <th style="width:12%;">HS Code</th>
      <th class="num" style="width:12%;">Qty</th>
      <th style="width:8%;">UOM</th>
      <th class="num" style="width:12%;">Unit Price</th>
      <th class="num" style="width:12%;">Total</th>
    </tr>
  </thead>
  <tbody>
    @foreach($doc['items'] as $idx => $item)
    <tr>
      <td>{{ $idx + 1 }}</td>
      <td>{{ $item['description'] ?? '' }} @if(!empty($item['packaging_type']))<div class="small muted">{{ $item['package_count'] ?? '' }} x {{ $item['packaging_type'] }}</div>@endif</td>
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
