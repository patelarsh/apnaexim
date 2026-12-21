@extends('pdf.trade_document', ['showTotals' => false, 'hideFinancials' => true])
@section('body')
<div class="section-box" style="padding:14px; font-size:9.8pt; line-height:1.6;">
  <div style="display:flex; justify-content:space-between; margin-bottom:12px;">
    <div><strong>Exchange For:</strong> <span class="mono">{{ $doc['currency_code'] }} {{ number_format((float) $doc['total_amount'], 2) }}</span></div>
    <div><strong>Date:</strong> {{ $doc['document_date'] }}</div>
  </div>
  <p style="margin:0 0 10px 0;">
    At sight (or per agreed tenor: <strong>{{ $doc['payment_terms'] ?? 'As agreed' }}</strong>), pay this First of Exchange (Second of the same tenor and date being unpaid) to the order of
    <strong>{{ $doc['bank']['bank_name'] ?? 'Authorized Dealer Bank' }}</strong> the sum of
    <strong>{{ $doc['amount_in_words'] ?? ($doc['currency_code'].' '.number_format((float) $doc['total_amount'], 2)) }}</strong>
    for value received as per Invoice No. <span class="mono">{{ $doc['document_number'] }}</span>.
  </p>
  <p style="margin:14px 0 0 0;">
    <strong>To (Drawee):</strong> {{ $doc['buyer']['company_name'] ?? 'Buyer' }}<br>
    @if(!empty($doc['buyer']['address']))<span class="small muted">{{ $doc['buyer']['address'] }}</span>@endif
  </p>
</div>
@endsection
