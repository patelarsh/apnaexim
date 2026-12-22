@extends('pdf.trade_document', ['showTotals' => true, 'showBank' => false, 'heading' => 'CREDIT NOTE'])
@section('body')
<div class="info-block" style="margin-top:0;">
  <div class="section-label">Adjustment Reason</div>
  <div>{{ $doc['reason'] ?? 'Credit adjustment as recorded.' }}</div>
</div>
<table class="items">
  <thead>
    <tr>
      <th style="width:70%;">Particulars</th>
      <th class="num" style="width:30%;">Credit Amount ({{ $doc['currency_code'] }})</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td>{{ $doc['reason'] ?? 'Credit adjustment' }}</td>
      <td class="num">{{ number_format((float) $doc['subtotal'], 2) }}</td>
    </tr>
  </tbody>
</table>
@endsection
