@extends('pdf.trade_document', ['showTotals' => false, 'hideFinancials' => true])
@section('body')
<div class="info-block" style="margin-top:0;">
  <div class="section-label">{{ $meta['name'] ?? 'Operational Financial / Compliance Record' }}</div>
  <div>{{ $meta['subtitle'] ?? 'Prepared for internal operations and partner reconciliation.' }}</div>
</div>

<table class="kv-grid">
  <tr>
    <td><div class="section-label">Reference Number</div><span class="mono">{{ $doc['document_number'] }}</span></td>
    <td><div class="section-label">Date</div>{{ \Illuminate\Support\Carbon::parse($doc['document_date'])->format('d M Y') }}</td>
    <td><div class="section-label">Currency</div><span class="mono">{{ $doc['currency_code'] ?? 'USD' }}</span></td>
    <td><div class="section-label">Amount</div><span class="mono" style="font-weight:700;">{{ $doc['currency_code'] ?? 'USD' }} {{ number_format((float) ($doc['total_amount'] ?? 0), 2) }}</span></td>
  </tr>
</table>

@if(!empty($doc['amount_in_words']))
  <div class="words-bar"><strong>Amount in Words:</strong> {{ $doc['amount_in_words'] }}</div>
@endif

@if(!empty($doc['items']))
<table class="items">
  <thead>
    <tr>
      <th style="width:6%;">#</th>
      <th style="width:52%;">Particulars / Reference</th>
      <th class="num" style="width:18%;">Quantity</th>
      <th class="num" style="width:24%;">Amount ({{ $doc['currency_code'] ?? 'USD' }})</th>
    </tr>
  </thead>
  <tbody>
    @foreach($doc['items'] as $idx => $item)
    <tr>
      <td>{{ $idx + 1 }}</td>
      <td>{{ $item['description'] ?? '-' }}</td>
      <td class="num">{{ number_format((float) ($item['quantity'] ?? 0), 2) }} {{ $item['uom_code'] ?? '' }}</td>
      <td class="num">{{ number_format((float) ($item['line_total'] ?? 0), 2) }}</td>
    </tr>
    @endforeach
  </tbody>
</table>
@endif
@endsection
