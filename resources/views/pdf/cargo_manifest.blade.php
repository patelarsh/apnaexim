@extends('pdf.trade_document', ['showTotals' => false, 'hideFinancials' => true])
@section('body')
<div class="info-block" style="margin-top:0;">
  <strong>Internal Cargo Manifest:</strong> Consolidation and container cargo summary for operations &amp; forwarder coordination.
</div>
<table class="items">
  <thead>
    <tr>
      <th style="width:5%;">#</th>
      <th style="width:39%;">Cargo Description</th>
      <th style="width:12%;">HS Code</th>
      <th class="num" style="width:10%;">Packages</th>
      <th class="num" style="width:12%;">Qty</th>
      <th class="num" style="width:11%;">Net Wt (kg)</th>
      <th class="num" style="width:11%;">Gross Wt (kg)</th>
    </tr>
  </thead>
  <tbody>
    @forelse($doc['items'] ?? [] as $idx => $item)
    <tr>
      <td>{{ $idx + 1 }}</td>
      <td>{{ $item['description'] ?? '-' }}</td>
      <td class="mono">{{ $item['hs_code'] ?? '-' }}</td>
      <td class="num">{{ $item['package_count'] ?? '-' }}</td>
      <td class="num">{{ number_format((float) ($item['quantity'] ?? 0), 2) }} {{ $item['uom_code'] ?? '' }}</td>
      <td class="num">{{ number_format((float) ($item['net_weight_kg'] ?? 0), 2) }}</td>
      <td class="num">{{ number_format((float) ($item['gross_weight_kg'] ?? 0), 2) }}</td>
    </tr>
    @empty
    <tr><td colspan="7" class="muted" style="text-align:center;">No cargo items linked to this manifest.</td></tr>
    @endforelse
  </tbody>
</table>
<div class="info-block">
  <strong>Manifest Summary:</strong> {{ $doc['total_packages'] ?? 0 }} packages &nbsp;|&nbsp;
  Net Weight: {{ number_format((float) ($doc['total_net_weight_kg'] ?? 0), 2) }} kg &nbsp;|&nbsp;
  Gross Weight: {{ number_format((float) ($doc['total_gross_weight_kg'] ?? 0), 2) }} kg
</div>
@endsection
