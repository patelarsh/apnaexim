@extends('pdf.trade_document', ['showTotals' => true, 'showBank' => true])
@section('body')
<div class="section-box" style="margin-top:0; margin-bottom:8px;">
  This International Sales Contract is made between the Seller ({{ $doc['exporter']['legal_name'] ?? 'Exporter' }}) and Buyer ({{ $doc['buyer']['company_name'] ?? 'Buyer' }}) for the goods and commercial terms listed below.
</div>
<table class="items">
  <thead>
    <tr>
      <th style="width:5%;">#</th>
      <th style="width:41%;">Commodity / Specification</th>
      <th style="width:12%;">HS Code</th>
      <th class="num" style="width:12%;">Quantity</th>
      <th style="width:8%;">UOM</th>
      <th class="num" style="width:11%;">Unit Price</th>
      <th class="num" style="width:11%;">Total</th>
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
<div class="section-box small">
  <strong>Force Majeure &amp; Dispute Resolution:</strong> Standard commercial force majeure applies. Disputes shall be resolved amicably before arbitration under agreed jurisdiction. Legal counsel review recommended before execution.
</div>
@endsection
