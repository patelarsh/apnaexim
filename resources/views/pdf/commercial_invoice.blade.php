@extends('pdf.trade_document', ['showTotals' => true, 'showBank' => true])
@section('body')
<table class="items">
  <thead>
    <tr>
      <th style="width:4%;">#</th>
      <th style="width:36%;">Description of Goods</th>
      <th style="width:11%;">HS Code</th>
      <th class="num" style="width:10%;">Pkgs</th>
      <th class="num" style="width:10%;">Qty</th>
      <th class="num" style="width:13%;">Unit Price ({{ $doc['currency_code'] }})</th>
      <th class="num" style="width:16%;">Amount ({{ $doc['currency_code'] }})</th>
    </tr>
  </thead>
  <tbody>
    @foreach($doc['items'] as $idx => $item)
    <tr>
      <td>{{ $idx + 1 }}</td>
      <td>{{ $item['description'] ?? '' }} @if(!empty($item['packaging_type']))<div class="small muted">{{ $item['packaging_type'] }}</div>@endif</td>
      <td class="mono">{{ $item['hs_code'] ?? '-' }}</td>
      <td class="num">{{ $item['package_count'] ?? '-' }}</td>
      <td class="num">{{ number_format((float) ($item['quantity'] ?? 0), 2) }} {{ $item['uom_code'] ?? '' }}</td>
      <td class="num">{{ number_format((float) ($item['unit_price'] ?? 0), 2) }}</td>
      <td class="num">{{ number_format((float) ($item['line_total'] ?? 0), 2) }}</td>
    </tr>
    @endforeach
  </tbody>
</table>
<div class="small muted">
  <strong>Total Packages:</strong> {{ $doc['total_packages'] }} &nbsp;|&nbsp;
  <strong>Net Weight:</strong> {{ number_format((float) $doc['total_net_weight_kg'], 2) }} kg &nbsp;|&nbsp;
  <strong>Gross Weight:</strong> {{ number_format((float) $doc['total_gross_weight_kg'], 2) }} kg
</div>
@endsection
