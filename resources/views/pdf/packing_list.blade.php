@extends('pdf.trade_document', ['showTotals' => false, 'hideFinancials' => true])
@section('body')
<table class="items">
  <thead>
    <tr>
      <th style="width:14%;">Pkg Range</th>
      <th style="width:32%;">Description of Goods</th>
      <th style="width:11%;">HS Code</th>
      <th class="num" style="width:10%;">Packages</th>
      <th style="width:11%;">Qty</th>
      <th class="num" style="width:11%;">Net Wt (kg)</th>
      <th class="num" style="width:11%;">Gross Wt (kg)</th>
    </tr>
  </thead>
  <tbody>
    @foreach($doc['items'] as $item)
    <tr>
      <td class="mono">{{ $item['package_range'] ?? '-' }}</td>
      <td>{{ $item['description'] ?? '' }} @if(!empty($item['packaging_type']))<div class="small muted">{{ $item['packaging_type'] }}</div>@endif</td>
      <td class="mono">{{ $item['hs_code'] ?? '-' }}</td>
      <td class="num">{{ $item['package_count'] ?? '-' }}</td>
      <td>{{ number_format((float) ($item['quantity'] ?? 0), 2) }} {{ $item['uom_code'] ?? '' }}</td>
      <td class="num">{{ number_format((float) ($item['net_weight_kg'] ?? 0), 2) }}</td>
      <td class="num">{{ number_format((float) ($item['gross_weight_kg'] ?? 0), 2) }}</td>
    </tr>
    @endforeach
  </tbody>
</table>
<div class="info-block">
  <strong>Package &amp; Weight Summary:</strong> {{ $doc['total_packages'] }} packages &nbsp;|&nbsp;
  Net Weight: {{ number_format((float) $doc['total_net_weight_kg'], 2) }} kg &nbsp;|&nbsp;
  Gross Weight: {{ number_format((float) $doc['total_gross_weight_kg'], 2) }} kg
  @if((float) $doc['total_cbm'] > 0) &nbsp;|&nbsp; Estimated Volume: {{ number_format((float) $doc['total_cbm'], 4) }} CBM @endif
</div>
@endsection
